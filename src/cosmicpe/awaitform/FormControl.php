<?php

declare(strict_types=1);

namespace cosmicpe\awaitform;

use InvalidArgumentException;
use function array_map;
use function array_search;
use function implode;

/**
 * Creates various form controls to customize a form. Each control has a "label"
 * property that displays some text right above the control. Ideally, this serves
 * the purpose of clarity and context. Multiple controls may share the same label
 * value in a specific form.
 *
 * @see AwaitForm::form()
 * @phpstan-import-type RawText from AwaitForm
 * @phpstan-import-type RawTextOrString from AwaitForm
 */
final class FormControl{

	/**
	 * Creates a horizontal divider. Useful when organizing sections.
	 *
	 * @return self
	 */
	public static function divider() : self{
		return new self(["type" => "divider", "text" => ""], ["readonly" => true]);
	}

	/**
	 * @param RawTextOrString $label
	 * @param non-empty-list<RawTextOrString> $options
	 * @param int $default
	 * @param RawTextOrString|null $tooltip
	 * @param array $tags
	 * @return self
	 */
	private static function dropdownGeneric(string|array $label, array $options, int $default, string|array|null $tooltip, array $tags = []) : self{
		($default >= 0 && $default < count($options)) || throw new InvalidArgumentException("Default value index {$default} is out of range");
		return new self([
			"type" => "dropdown", "text" => AwaitForm::rawTextOrString($label), "options" => array_map(AwaitForm::rawTextOrString(...), $options),
			"default" => $default, "tooltip" => $tooltip !== null ? AwaitForm::rawTextOrString($tooltip) : null
		], $tags);
	}

	/**
	 * Creates a dropdown from a list of choices ($options). $default is a value in
	 * $options, or null to select the first value in $options by default. Returns
	 * one of the values from $options as response.
	 *
	 * @param RawTextOrString $label
	 * @param non-empty-list<RawTextOrString> $options
	 * @param RawTextOrString|null $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function dropdown(string|array $label, array $options, string|array|null $default = null, string|array|null $tooltip = null) : self{
		if($default === null){
			$default_index = 0;
		}else{
			$default_index = array_search($default, $options, true);
			$default_index !== false || throw new InvalidArgumentException("Default value does not exist in options list");
		}
		return self::dropdownGeneric($label, $options, $default_index, $tooltip, ["return" => "mapping", "mapping" => $options]);
	}

	/**
	 * Creates a dropdown from a list of choices ($options). $default is an index of
	 * $options. Returns index position of one of the values from $options as response.
	 *
	 * @param RawTextOrString $label
	 * @param non-empty-list<RawTextOrString> $options
	 * @param int $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function dropdownIndex(string|array $label, array $options, int $default = 0, string|array|null $tooltip = null) : self{
		return self::dropdownGeneric($label, $options, $default, $tooltip, ["return" => "key"]);
	}

	/**
	 * Creates a dropdown from a list of choices ($options). $default is a value in
	 * $options, or null to select the first value in $options by default. A value
	 * $mapping is preserved server-side for every value in $options. Returns a value
	 * from $mapping corresponding to the index position in $options of the selected
	 * user response.
	 *
	 * @template TMapping
	 * @param RawTextOrString $label
	 * @param non-empty-list<RawTextOrString> $options
	 * @param non-empty-list<TMapping> $mapping
	 * @param TMapping|null $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function dropdownMap(string|array $label, array $options, array $mapping, mixed $default = null, string|array|null $tooltip = null) : self{
		if($default === null){
			$default_index = 0;
		}else{
			$default_index = array_search($default, $mapping, true);
			$default_index !== false || throw new InvalidArgumentException("Default value '{$default}' does not exist in options list");
		}
		return self::dropdownGeneric($label, $options, $default_index, $tooltip, ["return" => "mapping", "mapping" => $mapping]);
	}

	/**
	 * Creates a heading with a larger font size than normal text.
	 *
	 * @param RawTextOrString $label
	 * @return self
	 */
	public static function header(string|array $label) : self{
		return new self(["type" => "header", "text" => AwaitForm::rawTextOrString($label)], ["readonly" => true]);
	}

	/**
	 * Creates an input field initialized with a $default value. A non-empty $placeholder
	 * string may be supplied (such as "Enter text...") for display purpose. Returns the
	 * raw value supplied in this field as response.
	 *
	 * @param RawTextOrString $label
	 * @param RawTextOrString $placeholder
	 * @param string $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function input(string|array $label, string|array $placeholder = "", string $default = "", string|array|null $tooltip = null) : self{
		return new self([
			"type" => "input", "text" => AwaitForm::rawTextOrString($label),
			"placeholder" => AwaitForm::rawTextOrString($placeholder), "default" => $default,
			"tooltip" => $tooltip !== null ? AwaitForm::rawTextOrString($tooltip) : null
		]);
	}

	/**
	 * Creates a text box that display some given text.
	 *
	 * @param RawTextOrString $label
	 * @return self
	 */
	public static function label(string|array $label) : self{
		return new self(["type" => "label", "text" => AwaitForm::rawTextOrString($label)], ["readonly" => true]);
	}

	/**
	 * Creates a numeric slider initialized with a $default value. The user is asked to
	 * pick a value in the specified range in increments of $step. Returns the float
	 * value the slider points at.
	 *
	 * @param RawTextOrString $label
	 * @param float $min
	 * @param float $max
	 * @param float $step
	 * @param float $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function slider(string|array $label, float $min, float $max, float $step = 0.0, float $default = 0.0, string|array|null $tooltip = null) : self{
		return new self([
			"type" => "slider", "text" => AwaitForm::rawTextOrString($label), "min" => $min, "max" => $max,
			"step" => $step, "default" => $default, "tooltip" => $tooltip !== null ? AwaitForm::rawTextOrString($tooltip) : null
		]);
	}

	/**
	 * Creates a choice slider initialized with a $default value. Similar to a dropdown but
	 * the user is presented a slider instead. Returns a value in $steps that the slider
	 * points at.
	 *
	 * @param RawTextOrString $label
	 * @param non-empty-list<string> $steps
	 * @param string|null $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function stepSlider(string|array $label, array $steps, string|null $default = null, string|array|null $tooltip = null) : self{
		if($default === null){
			$default_index = 0;
		}else{
			$default_index = array_search($default, $steps, true);
			$default_index !== false || throw new InvalidArgumentException("Default value '{$default}' does not exist in steps list: '" . implode(", ", $steps) . "'");
		}
		return new self([
			"type" => "step_slider", "text" => AwaitForm::rawTextOrString($label), "steps" => $steps,
			"default" => $default_index, "tooltip" => $tooltip !== null ? AwaitForm::rawTextOrString($tooltip) : null
		]);
	}

	/**
	 * Creates a toggle checkbox initialized with a $default value. Returns a
	 * boolean value representing whether the checkbox is checked/enabled.
	 *
	 * @param RawTextOrString $label
	 * @param bool $default
	 * @param RawTextOrString|null $tooltip
	 * @return self
	 */
	public static function toggle(string|array $label, bool $default = false, string|array|null $tooltip = null) : self{
		return new self([
			"type" => "toggle", "text" => AwaitForm::rawTextOrString($label), "default" => $default,
			"tooltip" => $tooltip !== null ? AwaitForm::rawTextOrString($tooltip) : null
		]);
	}

	/**
	 * A control is represented as a pair of client-side $data and server-side $tags.
	 * Tags evaluate how return values from controls must be represented.
	 * @see ResponseProcessor::process() for more details.
	 *
	 * @param (array{type: string, text: string|array{rawtext: RawText}}&array<string, mixed>) $data
	 * @param array<string, mixed> $tags
	 */
	private function __construct(
		readonly public array $data,
		readonly public array $tags = []
	){}
}