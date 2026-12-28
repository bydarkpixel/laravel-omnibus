# Laravel Omnibus

Keep the price history of your products and show the lowest price of the last 30 days before a discount.

```blade
<x-omnibus-price :product="$product" />
```

> **€80.00** −20%
> Lowest price in the 30 days before the discount: €100.00

![Two price blocks. A price that falls from €100 to €80 shows −20%. A price that was raised from €80 to €120 a day before a sale at €90 shows no percentage, because the lowest price was €80](docs/prices.png)

Shops in the EU have to show this price next to every discount (Price Indication Directive 98/6/EC, Article 6a, added by the Omnibus Directive). The package saves each price change, finds the right prior price and counts the percentage from it.

- several currencies, each with its own history
- a block for the product page in English, Slovak, Czech, Polish and German
- a column for Filament tables, if you use Filament

**This is not legal advice.** The package helps you to follow the rules, but it does not guarantee that your shop complies with the law. Check your case with a lawyer.

## Install

You need PHP 8.3 or newer with the `intl` extension and Laravel 12.8 or newer, or Laravel 13. The Filament column works with Filament 4 and 5.

The package is not on Packagist yet, so tell Composer where it is:

```sh
composer config repositories.omnibus vcs https://github.com/bydarkpixel/laravel-omnibus
composer require bydarkpixel/laravel-omnibus:^0.2
php artisan migrate
```

Composer writes the exact commit into `composer.lock`. Commit that file, and read the [release notes](https://github.com/bydarkpixel/laravel-omnibus/releases) before you update.

## Set up

### 1. The model

Tell the package which prices your customers see now.

```php
use DarkPixel\Omnibus\HasPrices;
use DarkPixel\Omnibus\KeepsPriceHistory;
use DarkPixel\Omnibus\Price;

class Product extends Model implements HasPrices
{
    use KeepsPriceHistory;

    public function currentPrices(): array
    {
        return [
            Price::fromDecimal($this->sale_price ?? $this->price, 'EUR', reduced: $this->sale_price !== null),
        ];
    }
}
```

`reduced` says that you announce this price as a discount. Return one price for each currency; the first one is the default. If you keep prices in cents, write `new Price(1999, 'EUR')`. A product without a price returns an empty array.

Use the price that customers pay, with VAT.

`fromDecimal()` takes a plain number with a dot, like `"1299.90"`, and rounds half a cent up. It counts digit by digit, so nothing is lost to float arithmetic. Anything else, such as `"19,99"`, `"1 299.00"`, an empty text or a negative price, throws an `InvalidArgumentException`, and the save fails. Validate the price in your form.

From now on every saved change of the price goes into the history.

### 2. Products that you already have

```sh
php artisan omnibus:record-prices "App\Models\Product"
```

This saves today's prices as the start of the history. The package cannot know older prices. Import them if you have them:

```php
$product->priceHistory()->create([
    'amount' => 10000,
    'currency' => 'EUR',
    'reduced' => false,
    'starts_at' => '2026-11-01 00:00:00',
]);
```

While the known history is shorter than 30 days, the block says "Lowest price before the discount" and does not mention 30 days. If no earlier price is known at all, it shows the price without a discount.

### 3. Prices that change without a save

The history sees changes that go through Eloquent models. When a price lives in another table, such as `product_prices`, saving that row does not save the product. Call `$product->recordPrices()` after it.

Run the command from the schedule if your sales start by date, or if you change prices with `Product::query()->update(…)`:

```php
Schedule::command('omnibus:record-prices', [Product::class])->everyFiveMinutes();
```

A price that starts and ends between two runs is not in the history. When one product has a price that cannot be read, the command reports it, goes on with the others and ends with an error code.

## Show the price

### On a page

```blade
<x-omnibus-price :product="$product" currency="CZK" class="my-4" />
```

The language is the language of your app. The block has no styles of its own, only the classes `omnibus-price`, `omnibus-price-current`, `omnibus-price-discount` and `omnibus-price-prior`.

For a list of products load the histories together: `Product::with('priceHistory')->get()`.

### In your own code

```php
$reduction = $product->priceReduction('EUR'); // null when there is no discount to announce

$reduction->priorPrice->amount;   // 10000
$reduction->priorPrice->format(); // €100.00
$reduction->percentage();         // 20, always rounded down
$reduction->label();              // Lowest price in the 30 days before the discount: €100.00
$reduction->coversFullPeriod;     // false when the known history is shorter than 30 days
```

`percentage()` is `0` when the new price is not lower than the prior price. The block then shows no percentage. Do not announce such a price as a discount. It is also `0` for a real discount of less than 1%.

### In Filament

```php
use DarkPixel\Omnibus\Filament\PriorPriceColumn;

PriorPriceColumn::make()->currency('EUR'),
```

## Several discounts in a row

A product costs 100, then 80, then 60. What is the prior price of 60? EU countries answer differently, so choose the rule in the settings or for one product: `$product->priceReduction(rule: PriorPriceRule::FirstReduction)`.

| Rule | Prior price | In this example |
| --- | --- | --- |
| `EveryReduction` (default) | the lowest price in the 30 days before the latest reduction | 80 |
| `FirstReduction` | the lowest price in the 30 days before the first reduction | 100 |
| `LastPriceBeforeFirstReduction` | the price right before the first reduction | 100 |

The default follows the general rule and is allowed everywhere. `FirstReduction` is only for discounts that grow without a break. When the price goes up or the sale stops, the package starts a new row.

| Country | Discounts that grow | Goods that expire soon | Goods on sale for less than 30 days | Law |
| --- | --- | --- | --- | --- |
| Slovakia | `FirstReduction` allowed | exempt | since the start of the sale | [108/2024 Z. z., § 7](https://static.slov-lex.sk/static/SK/ZZ/2024/108/) |
| Czechia | `FirstReduction` allowed | exempt | since the start of the sale | [634/1992 Sb., § 12a](https://www.zakonyprolidi.cz/cs/1992-634) |
| Poland | `EveryReduction` only | `LastPriceBeforeFirstReduction` | since the start of the sale | [Dz.U. 2023 poz. 168, art. 4](https://api.sejm.gov.pl/eli/acts/DU/2023/168/text.pdf) |
| Germany | `FirstReduction` allowed | exempt if marked and reduced because they may spoil | no special rule | [PAngV § 11](https://www.gesetze-im-internet.de/pangv_2022/__11.html) |

Read on 27 December 2026. Laws change, so check them again. For exempt goods do not use the block.

EU sources: [Directive 98/6/EC, Article 6a](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:01998L0006-20220528), [Commission guidance 2021/C 526/02](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:52021XC1229(06)), [Court of Justice, C-330/23 Aldi Süd](https://curia.europa.eu/jcms/upload/docs/application/pdf/2024-09/cp240152en.pdf): the percentage has to be counted from the prior price.

## How the 30 days are counted

The period ends when the discount starts. It begins 30 days earlier, at the start of that day in your time zone. The price that was already valid at that moment also counts, and so do earlier sales. The prior price stays the same until the sale ends, even if it lasts longer than 30 days.

## What it does not know

| Case | What to do |
| --- | --- |
| Different prices in your shops or channels | use the trait on the model that holds the price of one shop |
| Weeks when the product was not on sale | choose a longer period with `days` |
| Discount codes for everybody | they count as a discount: return the reduced price from `currentPrices()` |
| Refunds and returned goods | nothing: they do not change the price that you announce |
| Loyalty programmes and personal offers | usually outside these rules, do not record them |
| A child class of your model | it has a history of its own; return the parent's name from `getMorphClass()` to share one |
| An observer that changes the price while it is saved | register it with the `ObservedBy` attribute, not in a service provider, so that it runs before the price is checked |
| The hour that repeats in autumn | set `app.timezone` to `UTC`, as Laravel does; a local time cannot tell the two hours apart |
| Models with UUID or ULID keys | call `Builder::morphUsingUuids()` or `Builder::morphUsingUlids()` before you migrate |

The history stays in the table `omnibus_price_changes` when a product is deleted. You may need it to prove your prices.

## Options

```sh
php artisan vendor:publish --tag=omnibus-config   # or omnibus-lang, omnibus-views
```

| Option | Default | What it does |
| --- | --- | --- |
| `rule` | `EveryReduction` | the rule for several discounts in a row |
| `days` | `30` | the length of the period; the law does not allow less than 30, so a smaller number counts as 30 |
| `timezone` | `Europe/Bratislava` | decides when a day starts |
| `decimals` | `ISK: 0` | currencies whose smallest unit is not a hundredth, such as `JPY: 0` or `KWD: 3`; add yours before you save the first price in it |

## Development

```sh
composer install
composer check    # code style, static analysis and tests
composer format   # fix the code style
```

## Help

Questions and bugs: [open an issue](https://github.com/bydarkpixel/laravel-omnibus/issues). If you want somebody to set this up for you, write to [DarkPixel](https://dark-pixel.com).

## License

MIT
