<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadBookingDocumentsRequest;
use App\Models\Booking;
use App\Services\ManagerNotifier;
use Illuminate\Http\RedirectResponse;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Документы до выдачи (паспорт, права) и фото акта осмотра на странице заявки.
 * Доступ — только по ссылке заявки; документы клиенту обратно не показываем (только отметку «получено»).
 */
class BookingDocumentsController extends Controller
{
    public function upload(UploadBookingDocumentsRequest $request, ManagerNotifier $notifier): RedirectResponse
    {
        $booking = $request->booking;
        $data = $request->validated();
        $files = array_filter($data['docs'] ?? []);
        if (! $files) {
            return back()->withErrors(['docs' => 'Выберите хотя бы один файл.']);
        }

        foreach ($files as $type => $file) {
            // Новый файл того же вида заменяет старый
            $booking->getMedia('documents')->filter(fn (Media $m) => $m->getCustomProperty('type') === $type)->each->delete();
            $booking->addMedia($file)
                ->usingFileName($type.'-'.bin2hex(random_bytes(8)).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg'))
                ->withCustomProperties(['type' => $type])
                ->toMediaCollection('documents');
        }

        $booking->forceFill(['documents_consent_at' => now(), 'documents_uploaded_at' => now(), 'documents_deleted_at' => null])->saveQuietly();
        $names = implode(', ', array_map(fn ($t) => mb_strtolower(Booking::DOCUMENTS[$t]), array_keys($files)));
        $booking->events()->create(['type' => 'note', 'comment' => 'Клиент загрузил документы: '.$names]);
        $notifier->send('📄 Заявка №'.$booking->id.': клиент загрузил документы ('.count($files).' файл.)', $booking, 'booking.documents');

        return redirect()->to($booking->statusUrl().'#documents')->with('documents_saved', true);
    }

    /** Фото акта осмотра для клиента — только свои и только из коллекций акта. */
    public function actPhoto(string $token, Media $media): BinaryFileResponse
    {
        $booking = Booking::query()->where('public_token', $token)->firstOrFail();
        abort_unless($media->model_type === Booking::class && (int) $media->model_id === $booking->id
            && in_array($media->collection_name, ['act_pickup', 'act_return'], true), 404);

        return response()->file($media->getPath(), ['Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex']);
    }
}
