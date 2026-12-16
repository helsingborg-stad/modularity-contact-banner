<?php

declare(strict_types=1);

namespace ModularityContactBanner\Module;

/**
 * Class ContactBanner
 * @package ModularityContact\Module
 */
class ContactBanner extends \Modularity\Module
{
    public $slug = 'contact-banner';
    public $supports = [];

    public function init()
    {
        $this->nameSingular = __('Contact banner', 'modularity-contact');
        $this->namePlural = __('Contact banners', 'modularity-contact');
        $this->description = __('Banner displaying contact details', 'modularity-contact');
    }

    /**
     * Data array
     * @return array $data
     */
    public function data(): array
    {
        $data = [];
        $fields = $this->getFields();
        $wpService = \Modularity\Helper\WpService::get();
        $fieldNamespace = 'mod_contactbanner_';

        $data['mainContent'] = $fields[$fieldNamespace . 'main_content'] ?? '';
        $data['headerBusinessHours'] = $fields[$fieldNamespace . 'header_business_hours'] ?? '';
        $data['displayOptions'] = (array) ($fields[$fieldNamespace . 'display_options'] ?? []);
        $data['hours'] = (array) ($fields[$fieldNamespace . 'hours_list'] ?? []);

        $data['openHours'] = [];

        if (in_array('open_hours', $data['displayOptions'])) {
            foreach ($data['hours'] as $key => $time) {
                $data['openHours'][] = "<span class='c-contact-banner__weekdays'>{$time['mod_contactbanner_weekdays']}:</span> {$time['mod_contactbanner_hours_from']} — {$time['mod_contactbanner_hours_to']}";
            }
        }

        $data['abnormalHours'] = $fields[$fieldNamespace . 'abnormalities_business_hours'] ?? false;

        if (empty($data['abnormalHours']['text'])) {
            $data['abnormalHours'] = false;
        }

        $data['hideMainContent'] = !in_array('main_content', $data['displayOptions']);
        $data['hideBusinessHours'] = !in_array('open_hours', $data['displayOptions']);
        $data['hideContentArea'] = $this->hideContentArea($data);
        $data['ctaIcon'] = $wpService->applyFilters('Modularity/ContactBanner/ctaIcon', 'arrow_forward');
        $data['language'] = $this->getLanguage();

        //Map module data to camel case vars
        $ctaList = $fields[$fieldNamespace . 'cta_list'] ?? [];
        $data['ctaList'] = is_array($ctaList) ? $ctaList : [];

        //Rename array items (cta)
        \array_walk($data['ctaList'], function (&$item) use ($fieldNamespace) {
            $item = $this->renameArrayKey($fieldNamespace . 'cta_title', 'title', $item);
            $item = $this->renameArrayKey($fieldNamespace . 'cta_icon', 'icon', $item);
            $item = $this->renameArrayKey($fieldNamespace . 'cta_content', 'content', $item);
            $item = $this->renameArrayKey($fieldNamespace . 'cta_url', 'url', $item);
            $item = $this->renameArrayKey($fieldNamespace . 'cta_onclick', 'onclick', $item);
            $item = $this->renameArrayKey($fieldNamespace . 'cta_label', 'label', $item);
        });

        //Format as objects
        \array_walk($data['ctaList'], static function (&$item) {
            $item = (object) $item;
        });

        //Add visual booleans for cta
        \array_walk($data['ctaList'], static function (&$item) {
            //Default value
            $item->displayCta = true;

            //If label is missing, hide
            if (empty($item->label)) {
                $item->displayCta = false;
            }

            if ($item->displayCta && ($item->onclick == '' && $item->url == '')) {
                $item->displayCta = false;
            }
        });

        //Use the module id for stable element ids, random fallback when missing (e.g. block preview)
        $data['uniqueID'] = !empty($this->ID) ? $this->ID : rand(1000, 9999);

        //Editor defined anchor, used as id so the module can be linked to with #anchor
        $data['anchor'] = $this->sanitizeAnchor((string) ($fields[$fieldNamespace . 'anchor'] ?? ''));
        $data['elementId'] = $data['anchor'] ?: 'contact-' . $data['uniqueID'];

        return $data;
    }

    /**
     * Sanitize an editor supplied anchor into a valid id attribute value.
     *
     * @param string $anchor
     * @return string
     */
    private function sanitizeAnchor(string $anchor): string
    {
        return sanitize_title(ltrim(trim($anchor), '#'));
    }

    /**
     * Tells wheter to show content area or not
     *
     * @param array $data
     * @return void
     */
    private function hideContentArea($data)
    {
        if (!empty($data['displayOptions'])) {
            return false;
        }

        return true;
    }

    /**
     * Rename array item
     * @return array
     */
    private function renameArrayKey($from, $to, $array)
    {
        $array[$to] = $array[$from];
        unset($array[$from]);
        return $array;
    }

    /**
     * Get the translated labels used by the module.
     *
     * @return object The language object.
     */
    private function getLanguage(): object
    {
        return (object) [
            'contact' => __('Contact', 'modularity-contact-banner'),
        ];
    }

    /**
     * Blade Template
     * @return string
     */
    public function template(): string
    {
        return 'contact-banner.blade.php';
    }

    /**
     * Style - Register & adding css
     * @return void
     */
    public function style()
    {
        $this->wpEnqueue?->add('css/modularity-contact-banner.css');
    }

    /**
     * Available "magic" methods for modules:
     * init()            What to do on initialization
     * data()            Use to send data to view (return array)
     * style()           Enqueue style only when module is used on page
     * script            Enqueue script only when module is used on page
     * adminEnqueue()    Enqueue scripts for the module edit/add page in admin
     * template()        Return the view template (blade) the module should use when displayed
     */
}
