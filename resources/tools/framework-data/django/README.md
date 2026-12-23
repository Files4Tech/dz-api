# Wilayas, dairas and communes of Algeria for Django

69 wilayas, 549 dairas and 1541 communes (division of 2026), with their names in French, English and Arabic.

1. Copy the folder `algeria` next to your other applications.
2. Add `"algeria"` to `INSTALLED_APPS`.
3. Create the tables: `python manage.py makemigrations algeria`, then `python manage.py migrate`
4. Fill the tables: `python manage.py load_algeria`

You can run `load_algeria` again: it updates the rows and creates no duplicate.

```python
communes = Commune.objects.filter(wilaya_id="16").order_by("name_fr")
```

The code of a wilaya is a string: "01", not 1.
