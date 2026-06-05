<?php

namespace App\Listeners;

use App\Models\DSubmissionAttachment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;

class HandleUploadSubmissionAttachement
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle($event)
    {
        if ($event->request->hasFile('attachment')) {
            $file = $event->request->file('attachment');
            $this->actionUpload($file, $event->tEmployeeSubmission->id);
        }

        if ($event->request->filled('base64attachment')) {
            //    this base64 save logic
            $attachment = $event->request->base64attachment;
            $this->actionBase64Upload($attachment, $event->tEmployeeSubmission->id);
        }

        if ($event->request->has('attachments')) {
            foreach ($event->request->file('attachments') as $file) {
                $this->actionUpload($file, $event->tEmployeeSubmission->id);
            }
        }
    }

    protected function actionUpload($file, $tEmployeeSubmissionId)
    {
        $fileHash = str_replace('.' . $file->extension(), '', $file->hashName());
        $fileName = $fileHash . '.' . $file->getClientOriginalExtension();

        if (Storage::disk('sftp')->putFileAs('public/uploads/submission/attach', $file, $fileName)) {
            DSubmissionAttachment::create([
                'id_submission' => $tEmployeeSubmissionId,
                'name' => $fileName,
                'real_name' => $file->getClientOriginalName()
            ]);
        }
        // Storage::putFileAs('public/uploads/submission/attach', $file, $fileName);
    }

    protected function actionBase64Upload($base64String, $tEmployeeSubmissionId)
    {
        // Decode the base64 string to obtain binary data
        // $binaryData = base64_decode($base64String['file'], true);
        $data = substr($base64String['file'], strpos($base64String['file'], ','));
        $data = base64_decode($data);
        // dd($data);
        // Generate a unique filename
        $filename = \Str::random(20) . '.' . $this->getExtensionFromBinary($data);

        // Save the file to the storage disk (sftp disk in this example)
        if (Storage::disk('sftp')->put('public/uploads/submission/attach/' . $filename, $data)) {
            DSubmissionAttachment::create([
                'id_submission' => $tEmployeeSubmissionId,
                'name' => $filename,
                'real_name' => $base64String['name']
            ]);
        }
    }

    /**
     *
     * @param  string  $base64String
     * @return string
     */
    private function getExtensionFromBinary($base64String)
    {
        $tmpFile = tmpFile();
        $tmpFilename = stream_get_meta_data($tmpFile)['uri'];
        file_put_contents($tmpFilename, $base64String);
        $mimeType = mime_content_type($tmpFilename) ?: null;
        fclose($tmpFile);

        $extensions = [
            'application/zip' => 'zip',
            'application/rar' => 'rar',
            'image/jpeg' => 'jpeg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/pdf' => 'pdf',
        ];

        $defaultExtension = 'txt';

        // Get extension from the array, or use the default
        return $extensions[$mimeType] ?? $defaultExtension;
    }
}
