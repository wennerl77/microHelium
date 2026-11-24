<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\ProblemAsset;
use Helium\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Gerencia upload e entrega segura de imagens vinculadas a ProblemStatement.
 */
class ProblemAssetController extends Controller
{
    /**
     * Apenas imagens raster são permitidas para evitar XSS via SVG inline.
     *
     * @var array<string, string>
     */
    private const MIME_TO_EXTENSION = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * Recebe upload de imagem no storage privado e retorna os metadados para inserção no enunciado.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'statement_id' => ['required', 'integer', 'exists:problem_statements,id'],
            'image' => [
                'required',
                'file',
                'mimes:png,jpg,jpeg,gif,webp',
                'mimetypes:image/png,image/jpeg,image/gif,image/webp',
                'max:5120',
            ],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('image');
        $mimeType = (string) $file->getMimeType();
        $extension = self::MIME_TO_EXTENSION[$mimeType] ?? null;

        if ($extension === null) {
            throw ValidationException::withMessages([
                'image' => [__('Formato de imagem não suportado.')],
            ]);
        }

        $uuid = (string) Str::uuid();
        $filename = "{$uuid}.{$extension}";
        $diskPath = "problem-assets/{$filename}";

        Storage::disk('local')->putFileAs('problem-assets', $file, $filename);

        $asset = ProblemAsset::create([
            'uuid' => $uuid,
            'statement_id' => (int) $validated['statement_id'],
            'disk_path' => $diskPath,
            'original_name' => Str::limit((string) $file->getClientOriginalName(), 255, ''),
            'mime_type' => $mimeType,
            'size_bytes' => (int) $file->getSize(),
            'uploaded_by' => $request->user()?->user_id,
        ]);

        return response()->json([
            'uuid' => $asset->uuid,
            'url' => route('problem-assets.show', ['uuid' => $asset->uuid], false),
            'original_name' => $asset->original_name,
        ], 201);
    }

    /**
     * Entrega a imagem respeitando as regras de visibilidade e liberação pré-prova.
     */
    public function show(Request $request, string $uuid): BinaryFileResponse
    {
        $asset = ProblemAsset::where('uuid', $uuid)->firstOrFail();

        $this->authorizeAssetAccess($asset, $request->user());

        if (! Storage::disk('local')->exists($asset->disk_path)) {
            abort(404);
        }

        $contentType = array_key_exists($asset->mime_type, self::MIME_TO_EXTENSION)
            ? $asset->mime_type
            : null;

        if ($contentType === null) {
            abort(404);
        }

        $response = response()->file(Storage::disk('local')->path($asset->disk_path), [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ]);

        $fallbackName = "{$asset->uuid}.".self::MIME_TO_EXTENSION[$contentType];
        $safeName = basename($asset->original_name) !== '' ? basename($asset->original_name) : $fallbackName;

        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $safeName);

        return $response;
    }

    /**
     * Valida se o usuário pode acessar o asset conforme o vínculo do enunciado.
     */
    private function authorizeAssetAccess(ProblemAsset $asset, ?User $user): void
    {
        $problems = Problem::where('statement_id', $asset->statement_id)
            ->with('contest')
            ->get();

        if ($problems->isNotEmpty()) {
            $canAccessAny = $problems->contains(
                fn (Problem $problem): bool => ProblemController::canAccessStatementFor($problem, $user)
            );

            if (! $canAccessAny) {
                abort(404);
            }

            return;
        }

        if (! ($user?->isAdmin() || $user?->isJudge())) {
            abort(403);
        }
    }
}
