import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl, SelectControl } from '@wordpress/components';
import './editor.scss';

export default function Edit({ attributes, setAttributes }) {
    
    // Get our attributes from the block's state
    const { count, category, featured, orderby } = attributes;

    return (
        <>
            {/* This is the settings sidebar */}
            <InspectorControls>
                <PanelBody title={__('Grid Settings', 'portfolio-grid')}>
                    
                    <TextControl
                        label={__('Number of Projects', 'portfolio-grid')}
                        type="number"
                        value={count}
                        onChange={(newCount) => setAttributes({ count: newCount })}
                    />
                    
                    <TextControl
                        label={__('Category Slug', 'portfolio-grid')}
                        value={category}
                        onChange={(newCategory) => setAttributes({ category: newCategory })}
                        help={__('Filter by a single project_type slug.', 'portfolio-grid')}
                    />

                    <ToggleControl
                        label={__('Show Only Featured Projects', 'portfolio-grid')}
                        checked={featured}
                        onChange={(isFeatured) => setAttributes({ featured: isFeatured })}
                    />

                    <SelectControl
                        label={__('Order By', 'portfolio-grid')}
                        value={orderby}
                        options={[
                            { label: 'Default (Featured first, then Date)', value: 'default' },
                            { label: 'Date', value: 'date' },
                            { label: 'Title', value: 'title' },
                        ]}
                        onChange={(newOrder) => setAttributes({ orderby: newOrder })}
                    />

                </PanelBody>
            </InspectorControls>

            {/* This is the placeholder you see in the editor */}
            <div {...useBlockProps()}>
                <p><strong>Portfolio Grid</strong></p>
                <p>Controls are in the settings sidebar. Your portfolio will render on the live page.</p>
            </div>
        </>
    );
}
