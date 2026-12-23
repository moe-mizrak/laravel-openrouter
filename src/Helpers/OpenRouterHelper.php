<?php

declare(strict_types=1);

namespace MoeMizrak\LaravelOpenrouter\Helpers;

use Illuminate\Support\Arr;
use JsonException;
use MoeMizrak\LaravelOpenrouter\DTO\CompletionTokensDetailsData;
use MoeMizrak\LaravelOpenrouter\DTO\CostResponseData;
use MoeMizrak\LaravelOpenrouter\DTO\ErrorData;
use MoeMizrak\LaravelOpenrouter\DTO\LimitResponseData;
use MoeMizrak\LaravelOpenrouter\DTO\PromptTokensDetailsData;
use MoeMizrak\LaravelOpenrouter\DTO\RateLimitData;
use MoeMizrak\LaravelOpenrouter\DTO\ResponseData;
use MoeMizrak\LaravelOpenrouter\DTO\UsageData;
use Psr\Http\Message\ResponseInterface;
use ReflectionException;

/**
 * OpenRouter helper class is responsible for providing helper methods such as forming responses, decoding JSON, filtering stream responses and so on.
 */
final class OpenRouterHelper
{
    private string $buffer = '';

    /**
     * Forms the response as ResponseData including id, model, object created, choices and usage if exits.
     *
     * @throws ReflectionException
     */
    public function formChatResponse(mixed $response = null): ResponseData
    {
        $usageArray = Arr::get($response, 'usage');

        $promptDetailsData = Arr::get($usageArray, 'prompt_tokens_details');
        $promptTokensDetails = $promptDetailsData
            ? new PromptTokensDetailsData(
                cached_tokens: Arr::get($promptDetailsData, 'cached_tokens'),
                cache_write_tokens: Arr::get($promptDetailsData, 'cache_write_tokens'),
                audio_tokens: Arr::get($promptDetailsData, 'audio_tokens'),
                video_tokens: Arr::get($promptDetailsData, 'video_tokens'),
            )
            : null;

        $completionDetailsData = Arr::get($usageArray, 'completion_tokens_details');
        $completionTokensDetails = $completionDetailsData
            ? new CompletionTokensDetailsData(
                reasoning_tokens: Arr::get($completionDetailsData, 'reasoning_tokens'),
                audio_tokens: Arr::get($completionDetailsData, 'audio_tokens'),
                image_tokens: Arr::get($completionDetailsData, 'image_tokens'),
                accepted_prediction_tokens: Arr::get($completionDetailsData, 'accepted_prediction_tokens'),
                rejected_prediction_tokens: Arr::get($completionDetailsData, 'rejected_prediction_tokens'),
            )
            : null;

        $usage = new UsageData(
            prompt_tokens: Arr::get($usageArray, 'prompt_tokens'),
            completion_tokens: Arr::get($usageArray, 'completion_tokens'),
            total_tokens: Arr::get($usageArray, 'total_tokens'),
            cost: Arr::get($usageArray, 'cost'),
            prompt_tokens_details: $promptTokensDetails,
            completion_tokens_details: $completionTokensDetails,
        );

        return new ResponseData(
            id: Arr::get($response, 'id'),
            model: Arr::get($response, 'model'),
            object: Arr::get($response, 'object'),
            created: Arr::get($response, 'created'),
            provider: Arr::get($response, 'provider'),
            citations: Arr::get($response, 'citations'),
            choices: Arr::get($response, 'choices'),
            usage: $usage,
        );
    }

    /**
     * Forms the cost response as CostResponseData.
     * First decodes the json response, then map it in CostResponseData to return the response.
     *
     * @throws ReflectionException
     */
    public function formCostsResponse(?ResponseInterface $response = null): CostResponseData
    {
        // Decode the json response
        $response = $this->jsonDecode($response);

        return new CostResponseData(
            id: Arr::get($response, 'data.id'),
            model: Arr::get($response, 'data.model'),
            total_cost: Arr::get($response, 'data.total_cost'),
            origin: Arr::get($response, 'data.origin'),
            created_at: Arr::get($response, 'data.created_at'),
            streamed: Arr::get($response, 'data.streamed'),
            cancelled: Arr::get($response, 'data.cancelled'),
            finish_reason: Arr::get($response, 'data.finish_reason'),
            generation_time: Arr::get($response, 'data.generation_time'),
            provider_name: Arr::get($response, 'data.provider_name'),
            tokens_prompt: Arr::get($response, 'data.tokens_prompt'),
            tokens_completion: Arr::get($response, 'data.tokens_completion'),
            native_tokens_prompt: Arr::get($response, 'data.native_tokens_prompt'),
            native_tokens_completion: Arr::get($response, 'data.native_tokens_completion'),
            num_media_prompt: Arr::get($response, 'data.num_media_prompt'),
            num_media_completion: Arr::get($response, 'data.num_media_completion'),
            app_id: Arr::get($response, 'data.app_id'),
            latency: Arr::get($response, 'data.latency'),
            moderation_latency: Arr::get($response, 'data.moderation_latency'),
            upstream_id: Arr::get($response, 'data.upstream_id'),
            usage: Arr::get($response, 'data.usage'),
        );
    }

    /**
     * Forms the response as LimitResponseData
     * First decodes the json response and get the result, then map it in LimitResponseData to return the response.
     *
     * @throws ReflectionException
     */
    public function formLimitResponse(?ResponseInterface $response = null): LimitResponseData
    {
        // Decode the json response
        $response = $this->jsonDecode($response);

        // Map the rate limit data if it exists.
        $rateLimitArray = Arr::get($response, 'data.rate_limit');
        $rateLimit = new RateLimitData(
            requests: Arr::get($rateLimitArray, 'requests'),
            interval: Arr::get($rateLimitArray, 'interval'),
        );

        // Map the response data to LimitResponseData and return it.
        return new LimitResponseData(
            label: Arr::get($response, 'data.label'),
            usage: Arr::get($response, 'data.usage'),
            limit_remaining: Arr::get($response, 'data.limit_remaining'),
            limit: Arr::get($response, 'data.limit'),
            is_free_tier: Arr::get($response, 'data.is_free_tier'),
            rate_limit: $rateLimit,
        );
    }

    public function jsonDecode(?ResponseInterface $response = null): mixed
    {
        return $response ? json_decode((string) $response->getBody(), true) : null;
    }

    /**
     * Discard any buffered partial line. Call this when starting a new
     * stream on a reused instance so fragments cannot leak between streams.
     */
    public function resetStreamingBuffer(): void
    {
        $this->buffer = '';
    }

    /**
     * It filters streaming response string so that response string is mapped into ResponseData.
     *
     * @throws ReflectionException
     */
    public function filterStreamingResponse(string $streamingResponse): array
    {
        $streamingResponse = $this->buffer.$streamingResponse;
        $this->buffer = '';

        $responseDataArray = [];

        $lines = explode("\n", $streamingResponse);

        foreach ($lines as $index => $line) {
            $isLastLine = $index === array_key_last($lines);
            $line = rtrim($line, "\r");

            // Skip blank lines and SSE keep-alive comments.
            if ($line === '' || str_starts_with($line, ':')) {
                continue;
            }

            if (! str_starts_with($line, 'data:')) {
                if ($isLastLine) {
                    // A chunk may end inside the 'data:' prefix (e.g. 'da'),
                    // so preserve the incomplete line for the next chunk.
                    $this->buffer = $line;
                }

                continue;
            }

            $payload = ltrim(substr($line, strlen('data:')));

            // Skip the stream terminator instead of buffering it into the next response.
            if ($payload === '[DONE]') {
                $this->buffer = '';
                break;
            }

            try {
                $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                                if ($isLastLine) {
                    // The chunk was split across reads; buffer the
                    // unterminated line until the rest arrives. A complete
                    // malformed line is dropped instead of corrupting the
                    // following chunk.
                    $this->buffer = $line;
                }

                continue;
            }

            if (! is_array($data)) {
                continue;
            }

            if (isset($data['error']) && is_array($data['error'])) {
                $responseDataArray[] = new ErrorData(
                    code: (int) ($data['error']['code'] ?? 0),
                    message: (string) ($data['error']['message'] ?? 'Unknown streaming error'),
                    metadata: isset($data['error']['metadata']) && is_array($data['error']['metadata']) ? $data['error']['metadata'] : null,
                );

                continue;
            }

            $responseDataArray[] = $this->formChatResponse($data);
        }

        return $responseDataArray;
    }
}
