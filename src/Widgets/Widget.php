<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Frontend\Assets;
use EazyMatch\WordPress\Plugin;
use WP_Widget;

/**
 * Basis voor de klassieke widgets. De `id_base` is die van 7.x, zodat geplaatste widgets en hun
 * instellingen behouden blijven. Voor nieuwe sites zijn er blokken met dezelfde inhoud.
 */
abstract class Widget extends WP_Widget
{
    /** @return array<string, array{label: string, type: string, default: mixed, options?: array<string, string>}> */
    abstract protected function fields(): array;

    /** @param array<string, mixed> $instance */
    abstract protected function content(array $instance): string;

    /**
     * @param array<string, mixed> $args
     * @param array<string, mixed> $instance
     */
    public function widget($args, $instance): void
    {
        $instance = $this->withDefaults(is_array($instance) ? $instance : []);
        Plugin::get(Assets::class)->enqueue('widget');
        $html = $this->content($instance);
        if ($html === '') {
            return;
        }
        $title = apply_filters('widget_title', (string) ($instance['title'] ?? ''), $instance, $this->id_base);
        echo $args['before_widget'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- van het thema
        if ($title !== '') {
            echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? ''); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates escapen zelf
        echo $args['after_widget'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Voor het blok met dezelfde inhoud: titel als kop, zonder de omhulling van een widgetgebied.
     *
     * @param array<string, mixed> $instance
     */
    public function renderBlock(array $instance): string
    {
        $instance = $this->withDefaults($instance);
        Plugin::get(Assets::class)->enqueue('widget');
        $html = $this->content($instance);
        if ($html === '') {
            return '';
        }
        $title = (string) ($instance['title'] ?? '');

        return ($title !== '' ? '<h2 class="emol-widget__title">' . esc_html($title) . '</h2>' : '') . $html;
    }

    /**
     * @param array<string, mixed> $new
     * @param array<string, mixed> $old
     *
     * @return array<string, mixed>
     */
    public function update($new, $old): array
    {
        $instance = [];
        foreach ($this->fields() as $name => $field) {
            $value = $new[$name] ?? null;
            $instance[$name] = match ($field['type']) {
                'checkbox' => empty($value) ? 0 : 1,
                'number' => is_numeric($value) ? (int) $value : $field['default'],
                default => sanitize_text_field((string) $value),
            };
        }

        return $instance;
    }

    /** @param array<string, mixed> $instance */
    public function form($instance): string
    {
        $instance = $this->withDefaults(is_array($instance) ? $instance : []);
        foreach ($this->fields() as $name => $field) {
            $id = $this->get_field_id($name);
            $fieldName = $this->get_field_name($name);
            $value = $instance[$name];
            echo '<p>';
            if ($field['type'] === 'checkbox') {
                printf('<input type="checkbox" class="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> <label for="%1$s">%4$s</label>', esc_attr($id), esc_attr($fieldName), checked((int) $value, 1, false), esc_html($field['label']));
            } elseif ($field['type'] === 'select') {
                printf('<label for="%1$s">%2$s</label><select class="widefat" id="%1$s" name="%3$s">', esc_attr($id), esc_html($field['label']), esc_attr($fieldName));
                foreach ($field['options'] ?? [] as $optionValue => $optionLabel) {
                    printf('<option value="%1$s" %2$s>%3$s</option>', esc_attr((string) $optionValue), selected((string) $value, (string) $optionValue, false), esc_html($optionLabel));
                }
                echo '</select>';
            } else {
                printf('<label for="%1$s">%2$s</label><input class="widefat" type="%3$s" id="%1$s" name="%4$s" value="%5$s" />', esc_attr($id), esc_html($field['label']), $field['type'] === 'number' ? 'number' : 'text', esc_attr($fieldName), esc_attr((string) $value));
            }
            echo '</p>';
        }

        return '';
    }

    /** @param array<string, mixed> $instance @return array<string, mixed> */
    private function withDefaults(array $instance): array
    {
        foreach ($this->fields() as $name => $field) {
            $instance[$name] ??= $field['default'];
        }

        return $instance;
    }
}
