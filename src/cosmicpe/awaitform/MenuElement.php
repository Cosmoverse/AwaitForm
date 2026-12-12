<?php

declare(strict_types=1);

namespace cosmicpe\awaitform;

/**
 * @phpstan-import-type RawText from AwaitForm
 * @phpstan-import-type RawTextOrString from AwaitForm
 */
final class MenuElement{

	public const BUTTON_IMAGE_TYPE_PATH = "path";
	public const BUTTON_IMAGE_TYPE_URL = "url";

	/**
	 * Creates a button with text and no image.
	 *
	 * @param RawTextOrString $text
	 * @return self
	 */
	public static function button(string|array $text) : self{
		return new self(["type" => "button", "text" => AwaitForm::rawTextOrString($text), "image" => null], ["interactable" => true]);
	}

	/**
	 * Creates a button with text and an image path (game resources).
	 *
	 * @param RawTextOrString $text
	 * @param non-empty-string $path
	 * @return self
	 */
	public static function buttonWithImagePath(string|array $text, string $path) : self{
		return new self(["type" => "button", "text" => AwaitForm::rawTextOrString($text), "image" => ["type" => self::BUTTON_IMAGE_TYPE_PATH, "data" => $path]], ["interactable" => true]);
	}

	/**
	 * Creates a button with text and an image URL (HTTP source).
	 *
	 * @param RawTextOrString $text
	 * @param non-empty-string $url
	 * @return self
	 */
	public static function buttonWithImageUrl(string|array $text, string $url) : self{
		return new self(["type" => "button", "text" => AwaitForm::rawTextOrString($text), "image" => ["type" => self::BUTTON_IMAGE_TYPE_URL, "data" => $url]], ["interactable" => true]);
	}

	/**
	 * Creates a horizontal divider. Useful when organizing sections.
	 *
	 * @return self
	 */
	public static function divider() : self{
		return new self(["type" => "divider", "text" => ""], ["interactable" => false]);
	}

	/**
	 * Creates a heading with a larger font size than normal text.
	 *
	 * @param RawTextOrString $label
	 * @return self
	 */
	public static function header(string|array $label) : self{
		return new self(["type" => "header", "text" => AwaitForm::rawTextOrString($label)], ["interactable" => false]);
	}

	/**
	 * Creates a text box that display some given text.
	 *
	 * @param RawTextOrString $label
	 * @return self
	 */
	public static function label(string|array $label) : self{
		return new self(["type" => "label", "text" => AwaitForm::rawTextOrString($label)], ["interactable" => false]);
	}

	/**
	 * @param array{type: string, text: string|array{rawtext: RawText}, image?: array{type: self::IMAGE_TYPE_*, data: non-empty-string}|null} $data
	 * @param array<string, mixed> $tags
	 */
	private function __construct(
		readonly public array $data,
		readonly public array $tags = []
	){}
}