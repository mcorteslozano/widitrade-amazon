<?php

namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Annotations as MongoDB;

/**
 * @MongoDB\Document(collection="products", repositoryClass="App\Repository\ProductRepository")
 * @MongoDB\Index(keys={"asin"="asc"})
 * @MongoDB\Index(keys={"salesRank"="asc"})
 */
class Product
{
    /**
     * @MongoDB\Id
     */
    private $id;

    /**
     * @MongoDB\Field(type="string")
     */
    private $asin;

    /**
     * @MongoDB\Field(type="string")
     */
    private $title;

    /**
     * @MongoDB\Field(type="string")
     */
    private $brand;

    /**
     * @MongoDB\Field(type="float")
     */
    private $price;

    /**
     * @MongoDB\Field(type="string")
     */
    private $priceDisplay;

    /**
     * @MongoDB\Field(type="string")
     */
    private $currency;

    /**
     * @MongoDB\Field(type="float")
     */
    private $savingsAmount;

    /**
     * @MongoDB\Field(type="int")
     */
    private $savingsPercentage;

    /**
     * @MongoDB\Field(type="string")
     */
    private $imageUrl;

    /**
     * @MongoDB\Field(type="string")
     */
    private $detailPageUrl;

    /**
     * @MongoDB\Field(type="collection")
     */
    private $features = [];

    /**
     * @MongoDB\Field(type="int")
     */
    private $salesRank;

    /**
     * @MongoDB\Field(type="bool")
     */
    private $freeShipping;

    /**
     * @MongoDB\Field(type="float")
     */
    private $rating;

    /**
     * @MongoDB\Field(type="float")
     */
    private $stars;

    /**
     * @MongoDB\Field(type="string")
     */
    private $ratingLabel;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getAsin(): ?string
    {
        return $this->asin;
    }

    public function setAsin(string $asin): self
    {
        $this->asin = $asin;
        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function setBrand(?string $brand): self
    {
        $this->brand = $brand;
        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getPriceDisplay(): ?string
    {
        return $this->priceDisplay;
    }

    public function setPriceDisplay(string $priceDisplay): self
    {
        $this->priceDisplay = $priceDisplay;
        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
        return $this;
    }

    public function getSavingsAmount(): ?float
    {
        return $this->savingsAmount;
    }

    public function setSavingsAmount(?float $savingsAmount): self
    {
        $this->savingsAmount = $savingsAmount;
        return $this;
    }

    public function getSavingsPercentage(): ?int
    {
        return $this->savingsPercentage;
    }

    public function setSavingsPercentage(?int $savingsPercentage): self
    {
        $this->savingsPercentage = $savingsPercentage;
        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): self
    {
        $this->imageUrl = $imageUrl;
        return $this;
    }

    public function getDetailPageUrl(): ?string
    {
        return $this->detailPageUrl;
    }

    public function setDetailPageUrl(string $detailPageUrl): self
    {
        $this->detailPageUrl = $detailPageUrl;
        return $this;
    }

    public function getFeatures(): array
    {
        return $this->features ?? [];
    }

    public function setFeatures(array $features): self
    {
        $this->features = $features;
        return $this;
    }

    public function getSalesRank(): ?int
    {
        return $this->salesRank;
    }

    public function setSalesRank(?int $salesRank): self
    {
        $this->salesRank = $salesRank;
        return $this;
    }

    public function isFreeShipping(): ?bool
    {
        return $this->freeShipping;
    }

    public function setFreeShipping(bool $freeShipping): self
    {
        $this->freeShipping = $freeShipping;
        return $this;
    }

    public function getRating(): ?float
    {
        return $this->rating;
    }

    public function setRating(float $rating): self
    {
        $this->rating = $rating;
        return $this;
    }

    public function getStars(): ?float
    {
        return $this->stars;
    }

    public function setStars(float $stars): self
    {
        $this->stars = $stars;
        return $this;
    }

    public function getRatingLabel(): ?string
    {
        return $this->ratingLabel;
    }

    public function setRatingLabel(string $ratingLabel): self
    {
        $this->ratingLabel = $ratingLabel;
        return $this;
    }

    /**
     * Obtener la cantidad de estrellas completas (para mostrar)
     */
    public function getFullStars(): int
    {
        return (int) floor($this->stars);
    }

    /**
     * Comprobar si hay una media estrella (para mostrar)
     */
    public function hasHalfStar(): bool
    {
        $decimal = $this->stars - floor($this->stars);
        return $decimal >= 0.25 && $decimal < 0.75;
    }

    /**
     * Obtener la cantidad de estrellas vacías (para mostrar)
     */
    public function getEmptyStars(): int
    {
        $fullStars = $this->getFullStars();
        $halfStar = $this->hasHalfStar() ? 1 : 0;
        return 5 - $fullStars - $halfStar;
    }
}
