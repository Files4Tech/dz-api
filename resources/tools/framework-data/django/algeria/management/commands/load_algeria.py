import json
from pathlib import Path

from django.core.management.base import BaseCommand
from django.db import transaction

from algeria.models import Commune, Daira, Wilaya

DATA = Path(__file__).resolve().parents[2] / "data"


class Command(BaseCommand):
    help = "Creates or updates the wilayas, the dairas and the communes of Algeria."

    @transaction.atomic
    def handle(self, *args, **options):
        # The order matters: the dairas need the wilayas, and the communes need both.
        for model, name in ((Wilaya, "wilayas"), (Daira, "dairas"), (Commune, "communes")):
            rows = json.loads((DATA / f"algeria-{name}.json").read_text(encoding="utf-8"))
            for row in rows:
                if "wilaya_code" in row:
                    row["wilaya_id"] = row.pop("wilaya_code")
                key = "code" if model is Wilaya else "id"
                model.objects.update_or_create(**{key: row.pop(key)}, defaults=row)
            self.stdout.write(f"{len(rows)} {name}")
