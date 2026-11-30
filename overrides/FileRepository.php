<?php

namespace Modules\Tenant\Modules\File\Repositories;

use DOMDocument;
use DOMXPath;
use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Helpers\SessionManager;
use Modules\Tenant\Modules\File\Models\File;
use Modules\Shared\Services\FileSystemService;
use Modules\Tenant\Modules\Classroom\Helpers\AnswerHelper;
use Modules\Tenant\Modules\Classroom\Helpers\ClassroomHelper;
use Modules\Tenant\Modules\Classroom\Helpers\CommentHelper;
use Modules\Tenant\Modules\Classroom\Helpers\ContentGroupHelper;
use Modules\Tenant\Modules\Classroom\Helpers\ContentHelper;
use Modules\Tenant\Modules\Classroom\Helpers\PublicationHelper;
use Modules\Tenant\Modules\Classroom\Models\Comment;
use Modules\Tenant\Modules\Classroom\Models\Content;
use Modules\Tenant\Modules\Classroom\Models\ContentGroup;
use Modules\Tenant\Modules\Classroom\Models\Publication;
use Modules\Tenant\Modules\Classroom\Repositories\CapacityRepository;
use Modules\Tenant\Modules\File\Helpers\FileHelper;
use Modules\Tenant\Modules\Training\Helpers\TrainingAnswerHelper;
use Modules\Tenant\Modules\Training\Helpers\TrainingContentGroupHelper;
use Modules\Tenant\Modules\Training\Helpers\TrainingContentHelper;
use Modules\Tenant\Modules\Training\Helpers\TrainingPublicationHelper;
use Modules\Tenant\Modules\User\Helpers\RolHelper;
use Modules\Tenant\Modules\User\Models\User;
use Modules\Tenant\Services\FileTenantService;
use ZipArchive;

class FileRepository
{
    public static function listByModel($polymorphic)
    {
        $files = $polymorphic->files()
            ->select('id', 'name as uuid', 'url', 'metadata')
            ->get()
            ->each(function ($file) {
                $file->metadata = json_decode($file->metadata);
            });

        return $files;
    }

    public static function download(string $uuid)
    {
        $file = File::byKey('name', $uuid);

        $metadata = json_decode($file->metadata);

        $type = $metadata->type;
        $filename = $metadata->originalName;

        $binary = FileSystemService::get($file->url);

        return [$binary, $type, $filename];
    }

    public static function preview(string $uuid): array
    {
        $file = File::byKey('name', $uuid);
        $session = SessionManager::get();
        $user = User::find($session->id);

        if ($user) {
            $fileable = $file->fileable;
            if ($fileable instanceof ContentGroup) {
                ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, (int) $fileable->classroom_id);
            } elseif ($fileable instanceof Content && $fileable->contentGroup) {
                ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, (int) $fileable->contentGroup->classroom_id);
            } elseif ($fileable instanceof Publication) {
                ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, (int) $fileable->classroom_id);
            } elseif ($fileable instanceof Comment && $fileable->commentable) {
                $cid = (int) ($fileable->commentable->contentGroup?->classroom_id ?? $fileable->commentable->classroom_id);
                ClassroomHelper::validateASTSAccess($user->person_id, $user->rol_id, $cid);
            }
        } else {
            RolHelper::validateAdminAccess();
        }

        $metadata = json_decode($file->metadata ?: '{}');
        $filename = (string) ($metadata->originalName ?? 'documento');
        $ext = strtolower((string) ($metadata->extension ?? pathinfo($filename, PATHINFO_EXTENSION)));

        if ($ext === 'docx') {
            $binary = FileSystemService::get($file->url);
            return [
                'kind' => 'html',
                'filename' => $filename,
                'extension' => $ext,
                'html' => self::renderDocxPreviewHtml($binary, $filename),
            ];
        }

        if ($ext === 'pdf' || in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
            return [
                'kind' => 'blob',
                'filename' => $filename,
                'extension' => $ext,
            ];
        }

        return [
            'kind' => 'unsupported',
            'filename' => $filename,
            'extension' => $ext,
        ];
    }

    private static function renderDocxPreviewHtml(string $binary, string $filename): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'docx_prev_');
        if ($tmpPath === false) {
            throw new Exception('No se pudo preparar la vista previa del documento.');
        }

        file_put_contents($tmpPath, $binary);
        $xmlContent = '';

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpPath) !== true) {
                throw new Exception('No se pudo abrir el archivo DOCX.');
            }
            $xmlContent = (string) $zip->getFromName('word/document.xml');
            $zip->close();
        } finally {
            @unlink($tmpPath);
        }

        $blocksHtml = '';
        if ($xmlContent !== '') {
            $dom = new DOMDocument();
            $prevErrors = libxml_use_internal_errors(true);
            $dom->loadXML($xmlContent);
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $body = $xpath->query('/w:document/w:body')->item(0);

            if ($body) {
                foreach ($body->childNodes as $child) {
                    if ($child->nodeName === 'w:p') {
                        $text = self::extractWordParagraphHtml($xpath, $child);
                        $pStyle = $xpath->evaluate('string(.//w:pStyle/@w:val)', $child);
                        if ($text === '') {
                            $blocksHtml .= '<p class="sp">&nbsp;</p>';
                        } elseif (stripos($pStyle, 'Heading') !== false || stripos($pStyle, 'Title') !== false || stripos($pStyle, 'Titulo') !== false) {
                            $blocksHtml .= '<h3>' . $text . '</h3>';
                        } else {
                            $blocksHtml .= '<p>' . $text . '</p>';
                        }
                    } elseif ($child->nodeName === 'w:tbl') {
                        $blocksHtml .= '<table><tbody>';
                        foreach ($xpath->query('./w:tr', $child) as $tr) {
                            $blocksHtml .= '<tr>';
                            foreach ($xpath->query('./w:tc', $tr) as $tc) {
                                $cellParts = [];
                                foreach ($xpath->query('.//w:p', $tc) as $p) {
                                    $pText = self::extractWordParagraphHtml($xpath, $p);
                                    if ($pText !== '') {
                                        $cellParts[] = $pText;
                                    }
                                }
                                $blocksHtml .= '<td>' . ($cellParts ? implode('<br>', $cellParts) : '&nbsp;') . '</td>';
                            }
                            $blocksHtml .= '</tr>';
                        }
                        $blocksHtml .= '</tbody></table>';
                    }
                }
            }
        }

        if ($blocksHtml === '') {
            $blocksHtml = '<p>El documento no contiene texto visible para vista previa.</p>';
        }

        $safeTitle = htmlspecialchars($filename, ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>' . $safeTitle . '</title>'
            . '<style>body{font-family:Segoe UI,Arial,sans-serif;font-size:13px;line-height:1.5;color:#1f2937;padding:24px;background:#fff;margin:0}h3{margin:14px 0 6px;color:#111827;font-size:15px}p{margin:0 0 8px}p.sp{margin:0 0 4px}table{width:100%;border-collapse:collapse;margin:10px 0 14px;font-size:12px}td{border:1px solid #d1d5db;padding:6px 8px;vertical-align:top}</style>'
            . '</head><body>' . $blocksHtml . '</body></html>';
    }

    private static function extractWordParagraphHtml(DOMXPath $xpath, $pNode): string
    {
        $out = '';
        foreach ($xpath->query('.//w:r', $pNode) as $run) {
            $runText = '';
            foreach ($xpath->query('.//w:t', $run) as $tNode) {
                $runText .= $tNode->textContent;
            }
            if ($runText === '') {
                continue;
            }
            $escaped = htmlspecialchars($runText, ENT_QUOTES, 'UTF-8');
            $isBold = $xpath->query('./w:rPr/w:b[not(@w:val="0") and not(@w:val="false")]', $run)->length > 0;
            $out .= $isBold ? '<strong>' . $escaped . '</strong>' : $escaped;
        }
        return trim($out);
    }

    public static function upload(Request $request)
    {
        FileHelper::validateRequest($request);

        switch ($request->model) {
            case 'content_group':
                $aux = ContentGroupHelper::validateUploadFile($request);
                break;
            case 'content':
                $aux = ContentHelper::validateUploadFile($request);
                break;
            case 'answer':
                $aux = AnswerHelper::validateUploadFile($request);
                break;
            case 'publication':
                $aux = PublicationHelper::validateUploadFile($request);
                break;
            case 'comment':
                $aux = CommentHelper::validateUploadFile($request);
                break;
            case 'training_content_group':
                $aux = TrainingContentGroupHelper::validateUploadFile($request);
                break;
            case 'training_content':
                $aux = TrainingContentHelper::validateUploadFile($request);
                break;
            case 'training_answer':
                $aux = TrainingAnswerHelper::validateUploadFile($request);
                break;
            case 'training_publication':
                $aux = TrainingPublicationHelper::validateUploadFile($request);
                break;
            default:
                throw new Exception('Modelo no admitido');
        }

        $file = FileHelper::uploadChunk($request);

        if (is_string($file)) {
            return $file;
        }

        FileHelper::validateFile($file);

        $prefix = strpos($request->model, 'training_') === 0 ? 'training_' : 'classroom_';
        $id = $prefix === 'training_' ? $aux->training_id : $aux->classroom_id;
        $path = $prefix . $id . '/' . $request->model . '_' . $request->model_id;

        FileTenantService::save($aux->polymorphic, $file, $path);
        FileHelper::deleteUploadedFile($file);

        if ($request->model === 'content_group' && $aux->polymorphic instanceof ContentGroup && $aux->polymorphic->title === 'Sílabo') {
            CapacityRepository::resetSyllabusReviewOnFileChange((int) $aux->classroom_id, true);
        }

        $result = self::listByModel($aux->polymorphic);

        return $result;
    }

    public static function delete(int $id, string $model)
    {
        if (!in_array($model, ['content_group', 'content', 'answer', 'publication', 'comment', 'training_content_group', 'training_content', 'training_answer', 'training_publication'])) {
            throw new Exception('Modelo no admitido');
        }

        $file = File::byKey('id', $id);
        $fileable = $file->fileable;

        switch ($model) {
            case 'content_group':
                ContentGroupHelper::validateDelete('file', $file);
                break;
            case 'content':
                ContentHelper::validateDelete('file', $file);
                break;
            case 'answer':
                AnswerHelper::validateDelete('file', $file);
                break;
            case 'publication':
                PublicationHelper::validateDelete('file', $file);
                break;
            case 'comment':
                CommentHelper::validateDelete('file', $file);
                break;
            case 'training_content_group':
                TrainingContentGroupHelper::validateDelete('file', $file);
                break;
            case 'training_content':
                TrainingContentHelper::validateDelete('file', $file);
                break;
            case 'training_answer':
                TrainingAnswerHelper::validateDelete('file', $file);
                break;
            case 'training_publication':
                TrainingPublicationHelper::validateDelete('file', $file);
                break;
            default:
                throw new Exception('Modelo no admitido');
        }

        FileTenantService::delete([$file]);

        if ($model === 'content_group' && $fileable instanceof ContentGroup && $fileable->title === 'Sílabo') {
            $hasRemaining = $fileable->files()->exists();
            CapacityRepository::resetSyllabusReviewOnFileChange((int) $fileable->classroom_id, $hasRemaining);
        }

        return 'Archivo eliminado correctamente';
    }
}
