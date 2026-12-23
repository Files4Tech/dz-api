from django.db import models


class Territory(models.Model):
    name_fr = models.CharField(max_length=100)
    name_en = models.CharField(max_length=100)
    name_ar = models.CharField(max_length=100)

    class Meta:
        abstract = True

    def __str__(self):
        return self.name_fr


class Wilaya(Territory):
    code = models.CharField(max_length=2, primary_key=True)


class Daira(Territory):
    id = models.PositiveIntegerField(primary_key=True)
    wilaya = models.ForeignKey(Wilaya, on_delete=models.PROTECT, related_name="dairas")


class Commune(Territory):
    id = models.PositiveIntegerField(primary_key=True)
    wilaya = models.ForeignKey(Wilaya, on_delete=models.PROTECT, related_name="communes")
    daira = models.ForeignKey(Daira, on_delete=models.PROTECT, related_name="communes")
