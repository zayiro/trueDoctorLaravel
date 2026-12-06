<?php

// galeria-video
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Services\Gallery\GalleryUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function __construct(private readonly GalleryUploader $uploader)
    {
    }

    /**
     * Vista de gestión de galería.
     */
    public function index()
    {
        $owner  = $this->getOwner();
        $images = $owner->gallery()->get();
        $limits = $this->uploader->viewData($owner, $images->count());

        return view('partner.gallery.index', compact('images', 'owner', 'limits'));
    }

    /**
     * Subir fotos y videos. Todo o nada: si un archivo no cumple, no se guarda ninguno.
     */
    public function store(Request $request)
    {
        $owner = $this->getOwner();
        $files = $request->file('images');

        if (! is_array($files) || count($files) === 0) {
            return back()->withErrors(['images' => 'Elige al menos una foto o un video. Si elegiste un video, puede que supere el tamaño máximo permitido.']);
        }

        $result = $this->uploader->upload($owner, array_values($files));

        if ($result['errors']) {
            return back()->withErrors(['images' => $result['errors']]);
        }

        $n = $result['saved'];

        return back()->with('success', $n === 1 ? 'Archivo subido correctamente.' : "$n archivos subidos correctamente.");
    }

    

    /**
     * Actualizar caption.
     */
    public function update(Request $request, GalleryImage $image)
    {
        $this->authorizeImage($image);

        $request->validate([
            'caption' => 'nullable|string|max:150',
        ]);

        $image->update(['caption' => $request->caption]);

        return response()->json(['ok' => true]);
    }

    /**
     * Reordenar. Solo se reordenan los archivos del propio usuario.
     */
    public function reorder(Request $request)
    {
        $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer|exists:gallery_images,id',
        ]);

        $owner = $this->getOwner();
        $mine  = GalleryImage::where('galleryable_id', $owner->id)
            ->where('galleryable_type', get_class($owner))
            ->whereIn('id', $request->order)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($request->order as $position => $id) {
            if (in_array((int) $id, $mine, true)) {
                GalleryImage::where('id', $id)->update(['order' => min(255, (int) $position)]);
            }
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Eliminar archivo (foto o video): se borra de la base y del disco.
     */
    public function destroy(GalleryImage $image)
    {
        $this->authorizeImage($image);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('success', $image->isVideo() ? 'Video eliminado.' : 'Imagen eliminada.');
    }

    

    /**
     * Obtener el perfil del usuario autenticado (doctor o clínica).
     */
    private function getOwner()
    {
        $user = Auth::user();

        return match ($user->role) {
            'doctor' => $user->doctor,
            'clinic' => $user->clinic,
            default  => abort(403),
        };
    }

    /**
     * Verificar que el archivo pertenece al usuario autenticado.
     */
    private function authorizeImage(GalleryImage $image): void
    {
        $owner = $this->getOwner();

        if (
            (int) $image->galleryable_id !== (int) $owner->id ||
            $image->galleryable_type !== get_class($owner)
        ) {
            abort(403, 'No tienes permiso para gestionar este archivo.');
        }
    }
}
