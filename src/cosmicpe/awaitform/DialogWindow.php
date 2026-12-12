<?php

declare(strict_types=1);

namespace cosmicpe\awaitform;

use Generator;
use pocketmine\player\Player;
use SOFe\AwaitGenerator\Await;

/**
 * @phpstan-import-type RawTextOrString from AwaitForm
 */
final class DialogWindow{

	/**
	 * @param PlayerManager $manager
	 * @param RawTextOrString $title
	 * @param RawTextOrString $content
	 * @param RawTextOrString $button1
	 * @param RawTextOrString $button2
	 */
	public function __construct(
		readonly private PlayerManager $manager,
		public string|array $title,
		public string|array $content,
		public string|array $button1,
		public string|array $button2
	){}

	/**
	 * @param Player $player
	 * @return Generator<mixed, Await::RESOLVE|Await::REJECT, mixed, bool>
	 */
	public function request(Player $player) : Generator{
		return yield from $this->manager->sendPlayerForm($player, [
			"type" => "modal",
			"title" => AwaitForm::rawTextOrString($this->title),
			"content" => AwaitForm::rawTextOrString($this->content),
			"button1" => AwaitForm::rawTextOrString($this->button1),
			"button2" => AwaitForm::rawTextOrString($this->button2)
		], ResponseProcessor::dialog());
	}

	/**
	 * @template TFallback
	 * @param Player $player
	 * @param TFallback $fallback
	 * @return Generator<mixed, Await::RESOLVE, mixed, bool|TFallback>
	 */
	public function requestOrFallback(Player $player, mixed $fallback) : Generator{
		try{
			return yield from $this->request($player);
		}catch(AwaitFormException){
			return $fallback;
		}
	}
}