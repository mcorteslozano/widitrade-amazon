<?php

namespace App\Service;

use App\Document\Product;
use Doctrine\ODM\MongoDB\DocumentManager;
use Psr\Log\LoggerInterface;

/**
 * Importa productos desde el JSON de Amazon a MongoDB
 */
class ProductImporterService
{
    private $documentManager;
    private $ratingGenerator;
    private $logger;

    public function __construct(
        DocumentManager $documentManager,
        RatingGeneratorService $ratingGenerator,
        LoggerInterface $logger
    ) {
        $this->documentManager = $documentManager;
        $this->ratingGenerator = $ratingGenerator;
        $this->logger = $logger;
    }

    public function importFromJson(string $jsonFilePath, bool $clearExisting = false): array
    {
        $stats = [
            'success' => 0,
            'failed' => 0,
            'total' => 0,
        ];

        if (!file_exists($jsonFilePath)) {
            throw new \RuntimeException("JSON file not found: {$jsonFilePath}");
        }

        $jsonContent = file_get_contents($jsonFilePath);
        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('JSON inválido: ' . json_last_error_msg());
        }

        if ($clearExisting) {
            $this->clearAllProducts();
            $this->logger->info('Productos existentes limpiados');
        }

        $items = $data['SearchResult']['Items'] ?? [];
        $stats['total'] = count($items);

        $this->logger->info("Iniciando importación de {$stats['total']} productos");

        foreach ($items as $index => $item) {
            try {
                $this->importProduct($item);
                $stats['success']++;

                // Flush cada 10 para mejor rendimiento
                if (($index + 1) % 10 === 0) {
                    $this->documentManager->flush();
                    $this->documentManager->clear();
                    $this->logger->info("Procesados " . ($index + 1) . " productos");
                }
            } catch (\Exception $e) {
                $stats['failed']++;
                $this->logger->error("Error al importar producto: " . $e->getMessage(), [
                    'asin' => $item['ASIN'] ?? 'unknown',
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->documentManager->flush();
        $this->documentManager->clear();

        $this->logger->info("Importación completada", $stats);

        return $stats;
    }

    private function importProduct(array $data): void
    {
        $asin = $data['ASIN'] ?? null;

        if (!$asin) {
            throw new \InvalidArgumentException('Producto sin ASIN');
        }

        $product = new Product();
        $product->setAsin($asin);

        $product->setTitle($data['ItemInfo']['Title']['DisplayValue'] ?? '');
        $product->setBrand($data['ItemInfo']['ByLineInfo']['Brand']['DisplayValue'] ?? null);

        $listing = $data['Offers']['Listings'][0] ?? null;
        if ($listing) {
            $price = $listing['Price'] ?? null;
            if ($price) {
                $product->setPrice($price['Amount'] ?? 0.0);
                $product->setPriceDisplay($price['DisplayAmount'] ?? '');
                $product->setCurrency($price['Currency'] ?? 'EUR');

                $savings = $price['Savings'] ?? null;
                if ($savings) {
                    $product->setSavingsAmount($savings['Amount'] ?? null);
                    $product->setSavingsPercentage($savings['Percentage'] ?? null);
                }
            }

            $deliveryInfo = $listing['DeliveryInfo'] ?? null;
            $product->setFreeShipping($deliveryInfo['IsFreeShippingEligible'] ?? false);
        }

        $imageUrl = $data['Images']['Primary']['Large']['URL'] ?? null;
        $product->setImageUrl($imageUrl);

        $product->setDetailPageUrl($data['DetailPageURL'] ?? '');

        $features = $data['ItemInfo']['Features']['DisplayValues'] ?? [];
        $product->setFeatures($features);

        // Buscar salesRank en los nodos de navegación
        $browseNodes = $data['BrowseNodeInfo']['BrowseNodes'] ?? [];
        $salesRank = null;
        foreach ($browseNodes as $node) {
            if (isset($node['SalesRank'])) {
                $salesRank = $node['SalesRank'];
                break;
            }
        }
        $product->setSalesRank($salesRank);

        // Generar rating consistente usando servicio
        $ratingData = $this->ratingGenerator->generateRating($asin);
        $product->setRating($ratingData['rating']);
        $product->setStars($ratingData['stars']);
        $product->setRatingLabel($ratingData['label']);

        $this->documentManager->persist($product);
    }

    private function clearAllProducts(): void
    {
        $repository = $this->documentManager->getRepository(Product::class);
        $products = $repository->findAll();

        foreach ($products as $product) {
            $this->documentManager->remove($product);
        }

        $this->documentManager->flush();
    }
}
