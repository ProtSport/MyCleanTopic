<?php
/**
 * Renderable interface
 * Defines contract for classes that can render HTML content
 */

if (!defined('ABSPATH')) {
    exit;
}

interface BCF_Renderable {
    
    /**
     * Render the component
     * 
     * @return void
     */
    public function render();
}