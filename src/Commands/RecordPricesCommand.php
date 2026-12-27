<?php

namespace DarkPixel\Omnibus\Commands;

use DarkPixel\Omnibus\HasPrices;
use Illuminate\Console\Command;

class RecordPricesCommand extends Command
{
    protected $signature = 'omnibus:record-prices {models* : Model classes that keep a price history}';

    protected $description = 'Save the current prices to the price history';

    public function handle(): int
    {
        foreach ((array) $this->argument('models') as $model) {
            if (! is_a($model, HasPrices::class, true)) {
                $this->error("{$model} does not implement ".HasPrices::class.'.');

                return self::FAILURE;
            }

            /** @var HasPrices $record */
            foreach ($model::query()->lazyById() as $record) {
                $record->recordPrices();
            }

            $this->info('Checked the prices of '.class_basename($model).'.');
        }

        return self::SUCCESS;
    }
}
