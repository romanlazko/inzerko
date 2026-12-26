<?php 

namespace App\Bots\pozor_baraholka_bot\Commands\UserCommands;

use Romanlazko\Telegram\App\BotApi;
use Romanlazko\Telegram\App\Commands\Command;
use Romanlazko\Telegram\App\Entities\Response;
use Romanlazko\Telegram\App\Entities\Update;

// Answers the contact links under announcements published before INZERKO.
class GetOwnerContact extends Command
{
    public static $command = 'get_owner_contact';

    public static $title = '';

    public static $pattern = "/^(\/start\s)(announcement)=(\d+)$/";

    protected $enabled = true;

    public function execute(Update $updates): Response
    {
        return BotApi::sendMessage([
            'text'          => "Объявление уже не актуально.\n\nНовые объявления ищите в INZERKO.",
            'reply_markup'  => BotApi::inlineKeyboardWithLink([
                'text'  => "Открыть INZERKO",
                'url'   => "https://t.me/inzerko_bot"
            ]),
            'chat_id'       => $updates->getChat()->getId(),
        ]);
    }
}
