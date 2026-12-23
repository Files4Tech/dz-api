<?php

namespace App\Service\Territory;

/**
 * The 11 wilayas that the law 26-06 of 4 April 2026 creates from the 58 wilayas of 2019.
 * Their numbers and their names come from the decree 26-206 (Journal officiel 40 of 2026).
 *
 * The names of the daïras and of the communes are those of the CSV file of
 * https://github.com/othmanus/algeria-cities, which follows the division of 2019.
 */
final class Division2026
{
    /**
     * Every daïra moves with all its communes.
     *
     * @var array<int, array{from: string, nameFr: string, nameAr: string, chefLieu: string, dairas: list<string>}>
     */
    public const WILAYAS = [
        59 => ['from' => '03', 'nameFr' => 'Aflou', 'nameAr' => 'أفلو', 'chefLieu' => 'Aflou', 'dairas' => ['Aflou', 'Brida', 'El Ghicha', 'Gueltat Sidi Saad', 'Oued Morra']],
        60 => ['from' => '05', 'nameFr' => 'Barika', 'nameAr' => 'بريكة', 'chefLieu' => 'Barika', 'dairas' => ['Barika', 'Djezzar', 'Seggana']],
        61 => ['from' => '07', 'nameFr' => 'El Kantara', 'nameAr' => 'القنطرة', 'chefLieu' => 'El Kantara', 'dairas' => ['Djemorah', 'El Kantara', 'El Outaya']],
        62 => ['from' => '12', 'nameFr' => 'Bir El Ater', 'nameAr' => 'بئر العاتر', 'chefLieu' => 'Bir-El-Ater', 'dairas' => ['Bir El Ater', 'Negrine']],
        63 => ['from' => '13', 'nameFr' => 'El Aricha', 'nameAr' => 'العريشة', 'chefLieu' => 'El Aricha', 'dairas' => ['Sidi Djillali']],
        64 => ['from' => '14', 'nameFr' => 'Ksar Chellala', 'nameAr' => 'قصر الشلالة', 'chefLieu' => 'Ksar Chellala', 'dairas' => ['Hamadia', 'Ksar Chellala']],
        65 => ['from' => '17', 'nameFr' => 'Aïn Oussera', 'nameAr' => 'عين وسارة', 'chefLieu' => 'Ain Oussera', 'dairas' => ['Ain Oussera', 'Birine', 'Had Sahary', 'Sidi Laadjel']],
        66 => ['from' => '17', 'nameFr' => 'Messaad', 'nameAr' => 'مسعد', 'chefLieu' => 'Messaad', 'dairas' => ['Faidh El Botma', 'Messaad']],
        67 => ['from' => '26', 'nameFr' => 'Ksar El Boukhari', 'nameAr' => 'قصر البخاري', 'chefLieu' => 'Ksar El Boukhari', 'dairas' => ['Ain Boucif', 'Aziz', 'Chahbounia', 'Chellalat El Adhaoura', 'Ksar El Boukhari', 'Ouled Antar']],
        68 => ['from' => '28', 'nameFr' => 'Bou Saâda', 'nameAr' => 'بوسعادة', 'chefLieu' => 'Bou Saada', 'dairas' => ['Ain El Melh', 'Ben Srour', 'Bousaada', 'Djebel Messaad', 'Khoubana', 'Medjedel', 'Ouled Sidi Brahim', 'Sidi Ameur']],
        69 => ['from' => '32', 'nameFr' => 'El Abiodh Sidi Cheikh', 'nameAr' => 'الأبيض سيدي الشيخ', 'chefLieu' => 'Labiodh Sidi Cheikh', 'dairas' => ['Boussemghoun', 'Chellala', 'Labiodh Sidi Cheikh']],
    ];

    /**
     * The daïra of Sebdou (wilaya 13) is the only one that is divided: these two communes
     * leave it for a new daïra, in the wilaya 63.
     */
    public const NEW_DAIRA = ['wilaya' => '63', 'from' => 'Sebdou', 'nameFr' => 'El Aricha', 'nameAr' => 'العريشة', 'communes' => ['El Aricha', 'El Gor']];

    /**
     * The new wilaya of a commune of the division of 2019, or null when its wilaya does not change.
     */
    public static function findWilayaCode(string $oldWilayaCode, string $daira, string $commune): ?string
    {
        if (self::isInNewDaira($oldWilayaCode, $daira, $commune)) {
            return self::NEW_DAIRA['wilaya'];
        }
        foreach (self::WILAYAS as $code => $wilaya) {
            if ($wilaya['from'] === $oldWilayaCode && \in_array($daira, $wilaya['dairas'], true)) {
                return (string) $code;
            }
        }

        return null;
    }

    public static function isInNewDaira(string $oldWilayaCode, string $daira, string $commune): bool
    {
        return self::WILAYAS[(int) self::NEW_DAIRA['wilaya']]['from'] === $oldWilayaCode
            && self::NEW_DAIRA['from'] === $daira
            && \in_array($commune, self::NEW_DAIRA['communes'], true);
    }
}
