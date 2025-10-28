<?php

namespace App\Controller;

use App\Document\Product;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class ProductController extends AbstractController
{
    private $documentManager;
    private $cache;

    public function __construct(DocumentManager $documentManager, CacheInterface $cache)
    {
        $this->documentManager = $documentManager;
        $this->cache = $cache;
    }

    /**
     * @Route("/", name="app_home")
     */
    public function home(): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        return $this->redirectToRoute('app_products');
    }

    /**
     * @Route("/products", name="app_products")
     */
    public function list(): Response
    {
        $products = $this->cache->get('products_list', function (ItemInterface $item) {
            $item->expiresAfter(3600); // 1 hora

            $repository = $this->documentManager->getRepository(Product::class);
            return $repository->findAllOrderedBySalesRank();
        });

        return $this->render('product/list.html.twig', [
            'products' => $products,
            'total_products' => count($products),
        ]);
    }
}
