<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;

#[Signature('agent')]
#[Description('Interact with an AI agent.')]
class AgentCommand extends Command
{
    protected array $history = [];

    protected ?string $previousResponseId = null;

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        while (true) {
            $prompt = text('What is own your mind?', required: true);

            $this->history[] = [
                'role' => 'user',
                'content' => $prompt,
            ];

            while (true) {
                $response = spin(
                    fn () => $this->runModel(),
                    'Hmm...thinking about that.'
                );

                $this->previousResponseId = $response['id'];

                if ($response['output'][0]['type'] === 'function_call') {
                    $call = $response['output'][0];

                    if ($call['name'] === 'get_current_time') {
                        $this->history[] = [
                            'type' => 'custom_tool_call_output',
                            'call_id' => $call['call_id'],
                            'output' => now()->toTimeString()
                        ];
                    }
                } else {
                    $this->info($response['output'][0]['content'][0]['text']);
                    break;
                }
            }
        }
    }

    /**
     * @return array|mixed
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function runModel(): mixed
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'instructions' => 'You are a helpful assistant.',
            'input' => $this->history,
            'tools' => [
                [
                    'type' => 'function',
                    'name' => 'get_current_time',
                    'description' => 'Get the current time.',
                ]
            ]
        ];

        if ($this->previousResponseId) {
            $payload['previous_response_id'] = $this->previousResponseId;
        }

        return Http::withToken(config('services.openai.key'))
            ->post('https://api.openai.com/v1/responses', $payload)
            ->throw()
            ->json();
    }
}
