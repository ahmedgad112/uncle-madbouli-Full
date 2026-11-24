<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use ParagonIE\CipherSweet\Backend\ModernCrypto;
use ParagonIE\CipherSweet\CipherSweet as CipherSweetEngine;
use ParagonIE\CipherSweet\EncryptedRow;
use ParagonIE\CipherSweet\KeyProvider\StringProvider;
use Throwable;

#[Signature('customers:encrypt-personal-data {key?} {--old-key=* : Additional CipherSweet keys to try when rotating mixed rows} {--force : Run without confirmation}')]
#[Description('Encrypt plaintext customer PII and rotate rows encrypted with previous CipherSweet keys')]
class EncryptCustomerPersonalDataCommand extends Command
{
    use ConfirmableTrait;

    /**
     * @var list<string>
     */
    private array $encryptedFields = [];

    public function handle(): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $newKey = $this->targetKey();

        if ($newKey === '') {
            $this->error('Set CIPHERSWEET_KEY in .env or pass the new key as the first argument.');

            return self::INVALID;
        }

        $newRow = $this->encryptedRowFor($newKey);
        $this->encryptedFields = $newRow->listEncryptedFields();
        $candidateKeys = $this->candidateKeys($newKey);
        $updatedRows = 0;
        $unreadableRows = 0;

        $query = DB::table((new Customer)->getTable())->orderBy('id');

        $this->getOutput()->progressStart($query->count());

        $query->each(function (object $record) use ($newRow, $candidateKeys, &$updatedRows, &$unreadableRows): void {
            $row = (array) $record;
            $plaintext = $this->recoverPlaintext($row, $candidateKeys);

            if ($plaintext === null) {
                DB::table((new Customer)->getTable())
                    ->where('id', $row['id'])
                    ->update(array_fill_keys($this->encryptedFields, null));

                DB::table('blind_indexes')
                    ->where('indexable_type', (new Customer)->getMorphClass())
                    ->where('indexable_id', $row['id'])
                    ->delete();

                $unreadableRows++;
                $updatedRows++;
                $this->newLine();
                $this->warn("Customer [{$row['id']}] could not be decrypted with any provided key. Encrypted fields were cleared.");
                $this->getOutput()->progressAdvance();

                return;
            }

            [$ciphertext, $indices] = $newRow->prepareRowForStorage($plaintext);

            DB::table((new Customer)->getTable())
                ->where('id', $row['id'])
                ->update(Arr::only($ciphertext, $this->encryptedFields));

            foreach ($indices as $name => $value) {
                DB::table('blind_indexes')->updateOrInsert([
                    'indexable_type' => (new Customer)->getMorphClass(),
                    'indexable_id' => $row['id'],
                    'name' => $name,
                ], [
                    'value' => $value,
                ]);
            }

            $updatedRows++;
            $this->getOutput()->progressAdvance();
        });

        $this->getOutput()->progressFinish();
        $this->info("Updated {$updatedRows} customer rows.");

        if ($unreadableRows > 0) {
            $this->warn("{$unreadableRows} row(s) had ciphertext that no provided key could decrypt.");
        }

        $this->info('Set CIPHERSWEET_KEY in .env to the same key you passed to this command, then run php artisan config:clear.');

        return self::SUCCESS;
    }

    private function targetKey(): string
    {
        return (string) ($this->argument('key') ?: config('ciphersweet.providers.string.key'));
    }

    /**
     * @return list<string>
     */
    private function candidateKeys(string $newKey): array
    {
        $keys = [
            $newKey,
            (string) config('ciphersweet.providers.string.key'),
            ...Arr::wrap($this->option('old-key')),
        ];

        return array_values(array_unique(array_filter($keys)));
    }

    private function encryptedRowFor(string $key): EncryptedRow
    {
        $encryptedRow = new EncryptedRow(
            new CipherSweetEngine(new StringProvider($key), new ModernCrypto),
            (new Customer)->getTable(),
        );

        Customer::configureCipherSweet($encryptedRow);
        $encryptedRow->setPermitEmpty(true);

        return $encryptedRow;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     * @return array<string, mixed>|null
     */
    private function recoverPlaintext(array $row, array $keys): ?array
    {
        foreach ($keys as $key) {
            $plaintext = $this->decryptWith($this->encryptedRowFor($key), $row);

            if ($plaintext !== null) {
                return $plaintext;
            }
        }

        if (! $this->rowLooksEncrypted($row)) {
            return $row;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function decryptWith(EncryptedRow $encryptedRow, array $row): ?array
    {
        try {
            return $encryptedRow->decryptRow($row);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function rowLooksEncrypted(array $row): bool
    {
        foreach ($this->encryptedFields as $field) {
            $value = $row[$field] ?? null;

            if (is_string($value) && str_starts_with($value, 'nacl:')) {
                return true;
            }
        }

        return false;
    }
}
