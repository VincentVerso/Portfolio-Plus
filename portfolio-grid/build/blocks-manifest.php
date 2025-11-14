<?php
// This file is generated. Do not modify it manually.
return array(
	'build' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'create-block/portfolio-grid',
		'version' => '0.1.0',
		'title' => 'Portfolio Grid',
		'category' => 'widgets',
		'icon' => 'portfolio',
		'description' => 'Displays a grid of portfolio projects.',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'count' => array(
				'type' => 'string',
				'default' => '6'
			),
			'category' => array(
				'type' => 'string',
				'default' => ''
			),
			'featured' => array(
				'type' => 'boolean',
				'default' => false
			),
			'orderby' => array(
				'type' => 'string',
				'default' => 'default'
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	)
);
