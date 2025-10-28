<?php

namespace App\Service;

/**
 * Genera ratings consistentes usando el ASIN como seed
 * Usa distribución gaussiana para que parezcan ratings reales
 */
class RatingGeneratorService
{
    private const RATING_LABELS = [
        [9.5, 10.0, 'Excepcional'],
        [9.0, 9.5, 'Excelente'],
        [8.5, 9.0, 'Muy Bueno'],
        [8.0, 8.5, 'Genial'],
        [7.5, 8.0, 'Bueno'],
        [7.0, 7.5, 'Aceptable'],
        [0.0, 7.0, 'Regular'],
    ];

    public function generateRating(string $asin): array
    {
        // Usar hash del ASIN como seed para tener siempre el mismo rating
        $hash = md5($asin);
        $seed = hexdec(substr($hash, 0, 8));

        mt_srand($seed);
        $random = mt_rand() / mt_getrandmax();

        $rating = $this->generateBellCurveRating($random);
        $stars = $this->ratingToStars($rating);
        $label = $this->getRatingLabel($rating);

        mt_srand(); // Reiniciar seed

        return [
            'rating' => round($rating, 1),
            'stars' => round($stars, 1),
            'label' => $label,
        ];
    }

    // Distribución gaussiana para ratings más realistas (mayoría entre 8.5-9.0)
    private function generateBellCurveRating(float $random): float
    {
        $u1 = $random;
        $u2 = mt_rand() / mt_getrandmax();

        $z0 = sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2);

        $rating = 8.8 + $z0 * 0.6;

        return max(7.0, min(9.9, $rating));
    }

    // Convierte rating de 0-10 a estrellas de 0-5
    private function ratingToStars(float $rating): float
    {
        $stars = 3.5 + ($rating - 7.0) / 3.0 * 1.5;

        return max(0, min(5, $stars));
    }

    private function getRatingLabel(float $rating): string
    {
        foreach (self::RATING_LABELS as [$min, $max, $label]) {
            if ($rating >= $min && $rating < $max) {
                return $label;
            }
        }

        return 'Regular';
    }
}
