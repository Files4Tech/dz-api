# Wilayas, dairas and communes of Algeria for Prisma

69 wilayas, 549 dairas and 1541 communes (division of 2026), with their names in French, English and Arabic.

1. Copy the models of `prisma/algeria.prisma` into your `schema.prisma`.
2. Copy `prisma/seed-algeria.ts` and the folder `prisma/data` into your folder `prisma`.
3. Create the tables: `npx prisma migrate dev --name algeria`
4. Call the function in your seed file, with your Prisma client, then run `npx prisma db seed`:

```ts
import { seedAlgeria } from './seed-algeria';

await seedAlgeria(prisma);
```

You can run the seed again: it fills only the empty tables. SQLite needs Prisma 5.12 or later.

```ts
const communes = await prisma.commune.findMany({ where: { wilayaCode: '16' }, orderBy: { nameFr: 'asc' } });
```

The code of a wilaya is a string: "01", not 1.
