<?php
namespace YNTech\Controllers;

use YNTech\Models\Category;
use YNTech\Models\Product;

class CategoryController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function show($slug) {
        $categoryModel = new Category($this->db);
        $productModel = new Product($this->db);

        $category = $categoryModel->findBySlug($slug);
        if (!$category) return null;

        $products = $categoryModel->getProducts($category['id']);
        $allCategories = $categoryModel->getAll();

        // Separate logic for all products (e.g. for search)
        $allProducts = $productModel->getAll(1000); // Simple fetch for now

        return [
            'category'       => $category,
            'products'       => $products,
            'allCategories'  => $allCategories,
            'allProducts'    => $allProducts
        ];
    }
}
