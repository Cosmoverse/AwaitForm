<?php

declare(strict_types=1);

namespace cosmicpe\awaitform;

use BadMethodCallException;
use InvalidArgumentException;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\Server;
use PrefixedLogger;
use ReflectionClass;
use function array_map;
use function is_string;
use function spl_object_id;

/**
 * @template TResponseResult
 * @phpstan-type RawTextPlain array{text: string}
 * @phpstan-type RawTextTranslate array{translate: string, with?: array{rawtext: list<array<string, mixed>>}}
 * @phpstan-type RawText list<RawTextPlain|RawTextTranslate>
 * @phpstan-type RawTextOrString (RawText|string)
 */
final class AwaitForm implements Form{

	private static PlayerManager $player_manager;

	public static function isRegistered() : bool{
		return isset(self::$player_manager);
	}

	public static function register(Plugin $plugin) : void{
		isset(self::$player_manager) && throw new BadMethodCallException(__CLASS__ . " is already registered");
		self::$player_manager = new PlayerManager($plugin);
	}

	private static function playerManagerNotFound() : PlayerManager{
		$class = new ReflectionClass(self::class);
		$logger = new PrefixedLogger(Server::getInstance()->getLogger(), $class->getShortName());
		$logger->warning("Property \$player_manager has not been initialized.");
		$logger->warning("This means you likely forgot to register this library on plugin enable.");
		$logger->warning("You can address this error by updating your plugin's onEnable method as below:");
		$logger->warning("```");
		$logger->warning("use {$class->name};");
		$logger->warning("protected function onEnable() : void{");
		$logger->warning("    if(!{$class->getShortName()}::isRegistered()){");
		$logger->warning("        {$class->getShortName()}::register(\$this);");
		$logger->warning("    }");
		$logger->warning("}");
		$logger->warning("```");
		throw new InvalidArgumentException("Could not find player manager");
	}

	/**
	 * @param RawTextOrString $component
	 * @return string|array{rawtext: RawText}
	 */
	public static function rawTextOrString(string|array $component) : string|array{
		return is_string($component) ? $component : ["rawtext" => $component];
	}

	/** @return RawTextPlain */
	public static function rawTextPlain(string $content) : array{
		return ["text" => $content];
	}

	/**
	 * @param list<string> $with
	 * @return RawTextTranslate
	 */
	public static function rawTextTranslate(string $content, array $with = []) : array{
		return $with === [] ? ["translate" => $content] : ["translate" => $content, "with" => self::rawTextOrString(
			array_map(static fn(string|array $arg) => is_string($arg) ? self::rawTextPlain($arg) : $arg, $with)
		)];
	}

	/**
	 * Creates a simple two-button dialogue window.
	 *
	 * @param RawTextOrString $title
	 * @param RawTextOrString $content
	 * @param RawTextOrString $button1
	 * @param RawTextOrString $button2
	 * @return DialogWindow
	 */
	public static function dialog(string|array $title, string|array $content, string|array $button1 = "gui.yes", string|array $button2 = "gui.no") : DialogWindow{
		return new DialogWindow(self::$player_manager ?? self::playerManagerNotFound(), $title, $content, $button1, $button2);
	}

	/**
	 * Creates a customizable form using various form controls.
	 * Returns user response mapped to respective $content keys.
	 * @param RawTextOrString $title
	 * @param array<TIndex, FormControl> $content
	 * @param array{type: "url"|"path", data: string}|null $icon {@see FormWindow::pathIcon(), FormWindow::urlIcon()}
	 * @param RawTextOrString|null $submit_button_text
	 * @return FormWindow<TIndex>
	 * @see FormControl for more details.
	 *
	 * @template TIndex of string|int
	 */
	public static function form(string|array $title, array $content, ?array $icon = null, string|array|null $submit_button_text = null) : FormWindow{
		return new FormWindow(self::$player_manager ?? self::playerManagerNotFound(), $title, $content, $icon, $submit_button_text);
	}

	/**
	 * Creates a multi-button window. Returns index of button corresponding
	 * to user response.
	 *
	 * @template TIndex of string|int
	 * @param RawTextOrString $title
	 * @param RawTextOrString $content
	 * @param array<TIndex, MenuElement> $elements
	 * @return MenuWindow<TIndex>
	 */
	public static function menu(string|array $title, string|array $content, array $elements) : MenuWindow{
		$values = [];
		foreach($elements as $index => $button){
			$values[] = [$button, $index];
		}
		return new MenuWindow(self::$player_manager ?? self::playerManagerNotFound(), $title, $content, $values);
	}

	/**
	 * @param array<string, mixed> $request
	 * @param array<string, mixed> $tags
	 * @param ResponseProcessor<TResponseResult> $processor
	 */
	public function __construct(
		readonly public array $request,
		readonly public array $tags,
		readonly public ResponseProcessor $processor
	){}

	public function jsonSerialize() : array{
		return $this->request;
	}

	public function handleResponse(Player $player, mixed $data) : void{
		if(!isset(self::$player_manager->pending[$id = $player->getId()][$fid = spl_object_id($this)])){
			return;
		}
		[$resolve, $reject] = self::$player_manager->pending[$id][$fid];
		unset(self::$player_manager->pending[$id][$fid]);
		if($data === null){
			$reject(new AwaitFormException(code: AwaitFormException::ERR_PLAYER_REJECTED));
			return;
		}
		try{
			$data = $this->processor->process($this->request, $this->tags, $data);
		}catch(InvalidArgumentException $e){
			$reject(new AwaitFormException(message: $e->getMessage(), code: AwaitFormException::ERR_VALIDATION_FAILED));
			throw new FormValidationException($e->getMessage(), $e->getCode(), $e);
		}
		$resolve($data);
	}
}