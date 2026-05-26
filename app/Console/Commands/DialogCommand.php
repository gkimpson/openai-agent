<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use JetBrains\PhpStorm\NoReturn;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;

#[Signature('dialog')]
#[Description('Converse with an AI model.')]
class DialogCommand extends Command
{
    protected array $history = [];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        while (true) {
            $prompt = text('What is own your mind?', required: true);

            $this->history[] = [
                'role' => 'user',
                'content' => $prompt,
            ];

            $response = spin(
                fn () => $this->runModel(),
                'Hmm...thinking about that.'
            );

            $this->history = [...$this->history, ...$response['output']];
            dump($this->history);

            $this->info($response['output'][0]['content'][0]['text']);
        }
    }

    /**
     * @param string $prompt
     * @return array|mixed
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function runModel(): mixed
    {
        return Http::withToken(config('services.openai.key'))->post('https://api.openai.com/v1/responses', [
            'model' => 'gpt-5.4-nano',
            'instructions' => 'You are a helpful assistant.',
            'input' => $this->history,
        ])
            ->throw()
            ->json();
    }
}
