<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use JetBrains\PhpStorm\NoReturn;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;

#[Signature('chat')]
#[Description('Receive an AI response.')]
class ChatCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $prompt = text('What is own your mind?', required: true);

        $response = spin(
            fn () => $this->runModel($prompt),
            'Hmm...thinking about that.'
        );

        $this->info($response['output'][0]['content'][0]['text']);
    }

    /**
     * @param string $prompt
     * @return array|mixed
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function runModel(string $prompt): mixed
    {
        return Http::withToken(config('services.openai.key'))->post('https://api.openai.com/v1/responses', [
            'model' => 'gpt-5.4-nano',
            'instructions' => 'You are a helpful assistant.',
            'input' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ])
            ->throw()
            ->json();
    }
}
