<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Support\Attachments\AttachmentStore;
use App\Support\Media\ImageStore;
use Illuminate\Support\Facades\DB;

/**
 * Suppression du compte (§5.1). Profil, appareils, rôles et sessions sont supprimés.
 * Les lots suivants compléteront cette action (anonymisation des candidatures et rapports, §27 / Q11).
 */
class DeleteAccount
{
    public function __construct(private readonly ImageStore $images) {}

    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user) {
            $files = array_filter([
                $user->profile?->avatar_path,
                ...DB::table('applications')->where('owner_id', $user->id)->pluck('icon_path')->all(),
            ]);
            // Pièces jointes envoyées par le membre (lot 9).
            $attachments = DB::table('attachments')->where('uploader_id', $user->id);
            $attachmentPaths = (clone $attachments)->pluck('path')->all();
            $attachments->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();

            DB::afterCommit(function () use ($files, $attachmentPaths) {
                foreach ($files as $path) {
                    $this->images->delete($path);
                }
                AttachmentStore::deleteFiles($attachmentPaths);
            });
        });
    }
}
