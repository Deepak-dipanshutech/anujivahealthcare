<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    $orders = $this->getFilteredSortedTableQuery()->with('items')->get();

                    return response()->streamDownload(fn () => self::csv($orders), 'orders-'.now()->format('Y-m-d').'.csv');
                }),
        ];
    }

    public static function csv(iterable $orders): void
    {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the text as UTF-8
        $row = fn (array $cells) => fputcsv($out, array_map(self::safe(...), $cells), escape: '');
        $row(['Order', 'Date', 'Customer', 'Phone', 'Email', 'Address', 'City', 'State', 'PIN', 'Items', 'Total', 'Method', 'Payment', 'Status']);
        foreach ($orders as $o) {
            $row([
                $o->order_number, $o->created_at?->format('Y-m-d H:i'), $o->customer_name, $o->customer_phone, $o->customer_email,
                $o->shipping_address, $o->city, $o->state, $o->postal_code,
                $o->items->map(fn ($i) => trim("{$i->product_name} {$i->pack_label}")." x{$i->quantity}")->implode('; '),
                $o->total_amount, $o->payment_method,
                Order::PAYMENT_STATUSES[$o->payment_status] ?? $o->payment_status,
                Order::STATUSES[$o->order_status] ?? $o->order_status,
            ]);
        }
        fclose($out);
    }

    /** Customer text must not run as a formula when the file is opened in Excel. */
    private static function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
