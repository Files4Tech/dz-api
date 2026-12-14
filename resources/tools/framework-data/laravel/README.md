# Wilayas, dairas and communes of Algeria for Laravel

69 wilayas, 549 dairas and 1541 communes (division of 2026), with their names in French, English and Arabic.

1. Copy the folders `app` and `database` into your project.
2. Create the tables: `php artisan migrate`
3. Fill the tables: `php artisan db:seed --class=AlgeriaTerritorySeeder`

You can run the seeder again: it updates the rows and creates no duplicate.

```php
$communes = Wilaya::findOrFail('16')->communes()->orderBy('name_fr')->get();
```

The code of a wilaya is a string: "01", not 1.
