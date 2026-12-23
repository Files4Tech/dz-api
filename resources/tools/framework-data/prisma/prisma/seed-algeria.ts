import { readFileSync } from 'node:fs';
import { join } from 'node:path';

type Names = { name_fr: string; name_en: string; name_ar: string };

// Run "prisma db seed" from the root of the project.
const read = <Row>(name: string): (Row & Names)[] =>
    JSON.parse(readFileSync(join(process.cwd(), `prisma/data/algeria-${name}.json`), 'utf8'));

const toNames = (row: Names) => ({ nameFr: row.name_fr, nameEn: row.name_en, nameAr: row.name_ar });

// "any": the place of the generated client depends on the version of Prisma and on your project.
export async function seedAlgeria(prisma: any): Promise<void> {
    // The order matters: the dairas need the wilayas, and the communes need both.
    if (await prisma.wilaya.count() === 0) {
        await prisma.wilaya.createMany({
            data: read<{ code: string }>('wilayas').map((row) => ({ code: row.code, ...toNames(row) })),
        });
    }
    if (await prisma.daira.count() === 0) {
        await prisma.daira.createMany({
            data: read<{ id: number; wilaya_code: string }>('dairas')
                .map((row) => ({ id: row.id, wilayaCode: row.wilaya_code, ...toNames(row) })),
        });
    }
    if (await prisma.commune.count() === 0) {
        await prisma.commune.createMany({
            data: read<{ id: number; wilaya_code: string; daira_id: number }>('communes')
                .map((row) => ({ id: row.id, wilayaCode: row.wilaya_code, dairaId: row.daira_id, ...toNames(row) })),
        });
    }
}
