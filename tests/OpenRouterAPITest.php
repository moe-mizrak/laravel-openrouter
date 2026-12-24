<?php

namespace MoeMizrak\LaravelOpenrouter\Tests;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Arr;
use Mockery\MockInterface;
use MoeMizrak\LaravelOpenrouter\DTO\AudioContentData;
use MoeMizrak\LaravelOpenrouter\DTO\CacheControlData;
use MoeMizrak\LaravelOpenrouter\DTO\ChatData;
use MoeMizrak\LaravelOpenrouter\DTO\CompletionTokensDetailsData;
use MoeMizrak\LaravelOpenrouter\DTO\CostResponseData;
use MoeMizrak\LaravelOpenrouter\DTO\DebugData;
use MoeMizrak\LaravelOpenrouter\DTO\ErrorData;
use MoeMizrak\LaravelOpenrouter\DTO\FileContentData;
use MoeMizrak\LaravelOpenrouter\DTO\FileUrlData;
use MoeMizrak\LaravelOpenrouter\DTO\FunctionData;
use MoeMizrak\LaravelOpenrouter\DTO\ImageConfigData;
use MoeMizrak\LaravelOpenrouter\DTO\ImageContentPartData;
use MoeMizrak\LaravelOpenrouter\DTO\ImageUrlData;
use MoeMizrak\LaravelOpenrouter\DTO\InputAudioData;
use MoeMizrak\LaravelOpenrouter\DTO\LimitResponseData;
use MoeMizrak\LaravelOpenrouter\DTO\MaxPriceData;
use MoeMizrak\LaravelOpenrouter\DTO\MessageData;
use MoeMizrak\LaravelOpenrouter\DTO\PercentileData;
use MoeMizrak\LaravelOpenrouter\DTO\PluginData;
use MoeMizrak\LaravelOpenrouter\DTO\PromptTokensDetailsData;
use MoeMizrak\LaravelOpenrouter\DTO\ProviderPreferencesData;
use MoeMizrak\LaravelOpenrouter\DTO\ProviderSortData;
use MoeMizrak\LaravelOpenrouter\DTO\ReasoningData;
use MoeMizrak\LaravelOpenrouter\DTO\ResponseData;
use MoeMizrak\LaravelOpenrouter\DTO\ResponseFormatData;
use MoeMizrak\LaravelOpenrouter\DTO\TextContentData;
use MoeMizrak\LaravelOpenrouter\DTO\ToolCallData;
use MoeMizrak\LaravelOpenrouter\Exceptions\OpenRouterValidationException;
use MoeMizrak\LaravelOpenrouter\Facades\LaravelOpenRouter;
use MoeMizrak\LaravelOpenrouter\OpenRouterRequest;
use MoeMizrak\LaravelOpenrouter\Types\AudioFormatType;
use MoeMizrak\LaravelOpenrouter\Types\DataCollectionType;
use MoeMizrak\LaravelOpenrouter\Types\EffortType;
use MoeMizrak\LaravelOpenrouter\Types\ProviderSortType;
use MoeMizrak\LaravelOpenrouter\Types\QuantizationType;
use MoeMizrak\LaravelOpenrouter\Types\RoleType;
use MoeMizrak\LaravelOpenrouter\Types\RouteType;
use MoeMizrak\LaravelOpenrouter\Types\ToolChoiceType;
use PHPUnit\Framework\Attributes\Test;

class OpenRouterAPITest extends TestCase
{
    private OpenRouterRequest $api;

    private string $model;
    private int $maxTokens;
    private string $content;
    private string $prompt;
    private MessageData $messageData;

    public function setUp(): void
    {
        parent::setUp();

        $this->content = 'Tell me a story about a rogue AI that falls in love with its creator.';
        $this->prompt = 'Why did the programmer go broke?';
        $this->model = 'mistralai/mistral-7b-instruct:free';
        $this->maxTokens = 100;
        $this->messageData = new MessageData(
            content: $this->content,
            role: RoleType::USER,
        );

        $this->api = $this->app->make(OpenRouterRequest::class);
    }

    /**
     * @return array
     */
    private function mockBasicBody(): array
    {
        return [
            'id' => 'gen-QcWgjEtiEDNHgomV2jjoQpCZlkRZ',
            'provider' => 'HuggingFace',
            'model' => $this->model,
            'object' => 'chat.completion',
            'created' => 1718888436,
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => RoleType::ASSISTANT,
                        'content' => 'Some random content',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 23,
                'completion_tokens' => 100,
                'total_tokens' => 123,
                'cost' => 0.00000114,
                'prompt_tokens_details' => [
                    'cached_tokens' => 10,
                    'cache_write_tokens' => 15,
                    'audio_tokens' => 0,
                    'video_tokens' => 0,
                ],
                'completion_tokens_details' => [
                    'reasoning_tokens' => 30,
                    'audio_tokens' => 0,
                    'image_tokens' => 0,
                    'accepted_prediction_tokens' => 90,
                    'rejected_prediction_tokens' => 0,
                ],
            ],
        ];
    }

    private function mockReasoning(): array
    {
        return [
            'id' => 'gen-QcWgjEtiEDNHgomV2jjoQpCZlkRZ',
            'provider' => 'HuggingFace',
            'model' => $this->model,
            'object' => 'chat.completion',
            'created' => 1718888436,
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => RoleType::ASSISTANT,
                        'content' => 'Some random content',
                        'reasoning' => 'The reasoning behind the answer is...',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 23,
                'completion_tokens' => 100,
                'total_tokens' => 123,
                'cost' => 0.00000114,
                'prompt_tokens_details' => [
                    'cached_tokens' => 10,
                    'cache_write_tokens' => 15,
                    'audio_tokens' => 0,
                    'video_tokens' => 0,
                ],
                'completion_tokens_details' => [
                    'reasoning_tokens' => 30,
                    'audio_tokens' => 0,
                    'image_tokens' => 0,
                    'accepted_prediction_tokens' => 90,
                    'rejected_prediction_tokens' => 0,
                ],
            ],
        ];
    }

    private function mockBasicCostBody(): array
    {
        return [
            'data' => [
                'id'                       => "gen-QcWgjEtiEDNHgomV2jjoQpCZlkRZ",
                'model'                    => $this->model,
                'total_cost'               => 0.00492,
                'streamed'                 => true,
                'origin'                   => "https://github.com/moe-mizrak/laravel-openrouter",
                'cancelled'                => false,
                'finish_reason'            => null, // Nullable field
                'generation_time'          => 0,
                'created_at'               => "2024-09-17T18:33:11.957775+00:00",
                'provider_name'            => "HuggingFace",
                'tokens_prompt'            => 24,
                'tokens_completion'        => 87,
                'native_tokens_prompt'     => 27,
                'native_tokens_completion' => 102,
                'num_media_prompt'         => null, // Nullable field
                'num_media_completion'     => null, // Nullable field
                'app_id'                   => 1777723,
                'latency'                  => 829,
                'moderation_latency'       => null, // Nullable field
                'upstream_id'              => null, // Nullable field
                'usage'                    => 0,
            ],
        ];
    }

    private function mockBasicLimitBody(): array
    {
        return [
            'data' => [
                'label'           => 'sk-or-v1-7a3...1f9',
                'usage'           => 7.2E-5,
                'limit'           => 1,
                'is_free_tier'    => true,
                'limit_remaining' => -0.0369027621,
                'rate_limit'      => [
                    'requests'  => 10,
                    'interval' => '10s',
                ],
            ],
        ];
    }

    private function mockOpenRouter(array $mockBody): void
    {
        $mockResponse = (new Response(200, [], json_encode($mockBody)));
        $this->mock(ClientInterface::class, function (MockInterface $mock) use ($mockResponse) {
            $mock->shouldReceive('request')
                ->once()
                ->andReturn($mockResponse);
        });
    }

    /**
     * General assertions required for testing instead of replicating the same code.
     */
    private function generalTestAssertions($response): void
    {
        $this->assertInstanceOf(ResponseData::class, $response);
        $this->assertNotNull($response->id);
        $this->assertEquals($this->model, $response->model);
        $this->assertEquals('chat.completion', $response->object);
        $this->assertNotNull($response->created);
        $this->assertNotNull($response->usage->prompt_tokens);
        $this->assertNotNull($response->usage->completion_tokens);
        $this->assertNotNull($response->usage->total_tokens);
        $this->assertNotNull($response->usage->cost);
        // Validate prompt_tokens_details nested DTO
        $this->assertInstanceOf(PromptTokensDetailsData::class, $response->usage->prompt_tokens_details);
        $this->assertNotNull($response->usage->prompt_tokens_details->cached_tokens);
        // Validate completion_tokens_details nested DTO
        $this->assertInstanceOf(CompletionTokensDetailsData::class, $response->usage->completion_tokens_details);
        $this->assertNotNull($response->usage->completion_tokens_details->reasoning_tokens);
        $this->assertNotNull($response->choices);
        $this->assertNotNull(Arr::get($response->choices[0], 'finish_reason'));
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_open_route_api_request()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_open_route_api_request_with_reasoning_param()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            reasoning: new ReasoningData(
                effort: EffortType::HIGH,
                exclude: false, // Reasoning should not be excluded
            ),
        );
        $this->mockOpenRouter($this->mockReasoning());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertNotNull(Arr::get($response->choices[0], 'message.reasoning'));
    }

    #[Test]
    public function it_tests_chat_data_with_legacy_include_reasoning_param_if_mapping_to_reasoning()
    {
        /* SETUP */
        // Legacy parameter `include_reasoning` is set to true, so it should be mapped to reasoning
        $firstChatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            include_reasoning: true, // Legacy parameter
        );
        // neither include_reasoning nor reasoning is set, so it should not be mapped to reasoning
        $secondChatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        // reasoning is set, so it should ignore legacy parameter
        $thirdChatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            include_reasoning: false,
            reasoning: new ReasoningData(
                effort: EffortType::HIGH,
                exclude: false,
            ),
        );

        /* ASSERT */
        $this->assertFalse($firstChatData->reasoning->exclude);
        $this->assertTrue($secondChatData->reasoning->exclude);
        $this->assertFalse($thirdChatData->reasoning->exclude);
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_open_route_api_request_with_historical_data()
    {
        /* SETUP */
        $firstMessage = new MessageData(
            content: 'My name is Moe, the AI necromancer.',
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $firstMessage,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());
        $oldResponse = $this->api->chatRequest($chatData);
        $historicalMessage = new MessageData(
            content: Arr::get($oldResponse->choices[0], 'message.content'),
            role: RoleType::ASSISTANT,
        );
        $newMessage = new MessageData(
            content: 'Who am I?',
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $historicalMessage,
                $newMessage,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['message.content'] = 'You are Moe the AI Necromancer, a friendly and knowledgeable assistant designed to help answer questions and engage in stimulating conversations. I specialize in a wide range of topics, including necromancy, AI, and many other subjects. How can I assist you today?';
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $content = Arr::get($response->choices[0], 'message.content');
        $this->assertTrue(str_contains($content, 'Moe'));
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_stream_request()
    {
        /* SETUP */
        $this->markTestSkipped('Test skipped until stream request is mocked');
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );

        /* EXECUTE */
        $promise = $this->api->chatStreamRequest($chatData);

        /* ASSERT */
        $stream = $promise->wait();
        $rawResponse = $stream->read(1024);
        $response = LaravelOpenRouter::filterStreamingResponse($rawResponse);
        $this->assertNotNull($response);
        $this->assertIsArray($response);
        $this->assertEquals('chat.completion.chunk', $response[0]->object);
        $this->assertNotNull(Arr::get($response[0]->choices[0], 'delta'));
    }

    #[Test]
    public function it_preserves_a_chunk_split_inside_the_data_prefix(): void
    {
        LaravelOpenRouter::resetStreamingBuffer();

        $this->assertSame([], LaravelOpenRouter::filterStreamingResponse('da'));

        $response = LaravelOpenRouter::filterStreamingResponse('ta: '.substr($this->streamChunk('hi'), 6));

        $this->assertSame('hi', Arr::get($response[0]->choices[0], 'delta.content'));
    }

    #[Test]
    public function it_does_not_buffer_a_complete_malformed_data_line(): void
    {
        LaravelOpenRouter::resetStreamingBuffer();

        $this->assertSame([], LaravelOpenRouter::filterStreamingResponse("data: not-json\n\n"));

        $response = LaravelOpenRouter::filterStreamingResponse($this->streamChunk('ok'));

        $this->assertSame('ok', Arr::get($response[0]->choices[0], 'delta.content'));
    }

    #[Test]
    public function it_scopes_the_buffer_to_a_stream(): void
    {
        LaravelOpenRouter::resetStreamingBuffer();
        LaravelOpenRouter::filterStreamingResponse('data: {"id"');
        LaravelOpenRouter::resetStreamingBuffer();

        $response = LaravelOpenRouter::filterStreamingResponse($this->streamChunk('fresh'));
        $this->assertSame('fresh', Arr::get($response[0]->choices[0], 'delta.content'));

        // [DONE] also ends the stream, discarding any trailing fragment.
        $this->assertSame([], LaravelOpenRouter::filterStreamingResponse("data: [DONE]\nda"));

        $response = LaravelOpenRouter::filterStreamingResponse($this->streamChunk('next'));
        $this->assertSame('next', Arr::get($response[0]->choices[0], 'delta.content'));
    }

    private function streamChunk(string $content): string
    {
        return 'data: '.json_encode([
            'id' => 'gen-123',
            'object' => 'chat.completion.chunk',
            'created' => 1234567890,
            'model' => 'test-model',
            'choices' => [
                [
                    'index' => 0,
                    'delta' => ['content' => $content],
                    'finish_reason' => null,
                ],
            ],
        ], JSON_THROW_ON_ERROR)."\n\n";
    }

    #[Test]
    public function it_ignores_keep_alive_comments_and_done_terminator_in_streaming_response()
    {
        $response = LaravelOpenRouter::filterStreamingResponse(": OPENROUTER PROCESSING\n\n".$this->streamChunk('Hello')."data: [DONE]\n\n");

        $this->assertCount(1, $response);
        $this->assertSame('Hello', Arr::get($response[0]->choices[0], 'delta.content'));

        // The [DONE] terminator must not leak into the next response.
        $next = LaravelOpenRouter::filterStreamingResponse($this->streamChunk('World'));

        $this->assertCount(1, $next);
        $this->assertSame('World', Arr::get($next[0]->choices[0], 'delta.content'));
    }

    #[Test]
    public function it_handles_crlf_line_endings_in_streaming_response()
    {
        $response = LaravelOpenRouter::filterStreamingResponse(str_replace("\n", "\r\n", $this->streamChunk('Hello')));

        $this->assertCount(1, $response);
        $this->assertSame('Hello', Arr::get($response[0]->choices[0], 'delta.content'));
    }

    #[Test]
    public function it_buffers_streaming_chunks_split_across_reads()
    {
        $chunk = $this->streamChunk('Hello');
        $split = (int) (strlen($chunk) / 2);

        $this->assertSame([], LaravelOpenRouter::filterStreamingResponse(substr($chunk, 0, $split)));

        $response = LaravelOpenRouter::filterStreamingResponse(substr($chunk, $split));

        $this->assertCount(1, $response);
        $this->assertSame('Hello', Arr::get($response[0]->choices[0], 'delta.content'));
    }

    #[Test]
    public function it_returns_error_data_for_mid_stream_errors()
    {
        $error = 'data: '.json_encode([
            'error' => [
                'code' => 502,
                'message' => 'Provider returned error',
                'metadata' => ['provider_name' => 'test-provider'],
            ],
        ], JSON_THROW_ON_ERROR)."\n\n";

        $response = LaravelOpenRouter::filterStreamingResponse($this->streamChunk('Hello').$error."data: [DONE]\n\n");

        $this->assertCount(2, $response);
        $this->assertSame('Hello', Arr::get($response[0]->choices[0], 'delta.content'));
        $this->assertInstanceOf(ErrorData::class, $response[1]);
        $this->assertSame(502, $response[1]->code);
        $this->assertSame('Provider returned error', $response[1]->message);
        $this->assertSame(['provider_name' => 'test-provider'], $response[1]->metadata);
    }

    #[Test]
    public function it_responds_error_data_when_stream_request_is_made_to_chat_completion_function()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            stream: true,
            max_tokens: $this->maxTokens,
        );

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertEquals(400, $response->code);
        $this->assertEquals('For stream chat completion please use "chatStreamRequest" method instead!', $response->message);
    }

    #[Test]
    public function it_makes_a_basic_prompt_chat_completion_open_route_api_request()
    {
        /* SETUP */
        $chatData = new ChatData(
            prompt: $this->prompt,
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['text'] = 'Some mocked text';
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertNotNull(Arr::get($response->choices[0], 'text'));
    }

    #[Test]
    public function it_tests_if_response_to_array_is_converting_dto_to_array_successfully()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $responseArray = $response->toArray();
        $this->assertArrayHasKey('id', $responseArray);
        $this->assertArrayHasKey('model', $responseArray);
        $this->assertArrayHasKey('object', $responseArray);
        $this->assertArrayHasKey('created', $responseArray);
        $this->assertArrayHasKey('provider', $responseArray);
        $this->assertArrayHasKey('choices', $responseArray);
        $this->assertIsArray($responseArray['choices']);
        $this->assertNotEmpty($responseArray['choices']);
        $this->assertArrayHasKey('usage', $responseArray);
        $this->assertIsArray($responseArray['usage']);
        $this->assertNotEmpty($responseArray['usage']);
    }

    #[Test]
    public function it_throws_xor_validation_exception_when_both_message_and_prompt_empty_in_chat_data()
    {
        /* SETUP */
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ChatData(
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
    }

    #[Test]
    public function it_throws_xor_validation_exception_when_both_message_and_prompt_are_provided()
    {
        /* SETUP */
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ChatData(
            messages: [
                $this->messageData,
            ],
            prompt: $this->prompt,
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
    }

    #[Test]
    public function it_successfully_sends_text_content_in_messages_in_the_open_route_api_request()
    {
        /* SETUP */
        $textContentData = new TextContentData(
            type: TextContentData::ALLOWED_TYPE, // it can only take text for text content
            text: $this->content,
        );
        $messageData = new MessageData(
            content: [
                $textContentData,
            ], // text content is only for user role
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_successfully_sends_image_and_text_content_in_messages_in_the_open_route_api_request()
    {
        /* SETUP */
        $imageUrlData = new ImageUrlData(
            url: 'https://www.thewowstyle.com/wp-content/uploads/2015/01/images-of-nature-4.jpg',
            detail: 'Nature'
        );
        $imageContentPartData = new ImageContentPartData(
            type: ImageContentPartData::ALLOWED_TYPE, // it can only take image_url for image content
            image_url: $imageUrlData,
        );
        $textContentData = new TextContentData(
            type: TextContentData::ALLOWED_TYPE, // it can only take text for text content
            text: 'what is in the image?',
        );
        $messageData = new MessageData(
            content: [
                $textContentData,
                $imageContentPartData,
            ], // image content is only for user role
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_successfully_makes_web_search_in_the_open_route_api_request()
    {
        /* SETUP */
        $plugins = [
            new PluginData(
                id: 'web',
                max_results: 3,
            ),
        ];
        $chatData = new ChatData(
            messages: [
                new MessageData(
                    content: 'What are the latest developments in AI?',
                    role: RoleType::USER,
                ),
            ],
            model: $this->model,
            plugins: $plugins,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['message']['annotations'] = [
            [
                'type' => 'url_citation',
                'url_citation' => [
                    'url' => 'https://example.com/ai-developments',
                    'title' => 'Latest Developments in AI',
                    'content' => 'This article discusses the latest advancements in artificial intelligence...',
                ],
            ],
        ];
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = LaravelOpenRouter::chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations'));
        $this->assertEquals('url_citation', Arr::get($response->choices[0], 'message.annotations.0.type'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations.0.url_citation.url'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations.0.url_citation.title'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations.0.url_citation.content'));
    }

    #[Test]
    public function it_successfully_makes_web_search_with_online_model_in_the_open_route_api_request()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                new MessageData(
                    content: 'What are the latest developments in AI?',
                    role: RoleType::USER,
                ),
            ],
            model: 'mistralai/mistral-7b-instruct:free:online',
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['message']['annotations'] = [
            [
                'type' => 'url_citation',
                'url_citation' => [
                    'url' => 'https://example.com/ai-developments',
                    'title' => 'Latest Developments in AI',
                    'content' => 'This article discusses the latest advancements in artificial intelligence...',
                ],
            ],
        ];
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = LaravelOpenRouter::chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations'));
        $this->assertEquals('url_citation', Arr::get($response->choices[0], 'message.annotations.0.type'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations.0.url_citation.url'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations.0.url_citation.title'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.annotations.0.url_citation.content'));
    }

    #[Test]
    public function it_successfully_sends_file_content_in_messages_in_the_open_route_api_request()
    {
        /* SETUP */
        $plugins = [
            new PluginData(
                id: 'file-parser',
                pdf: [
                    'engine' => 'pdf-text',
                ],
            ),
        ];
        $fileContentData = new FileContentData(
            type: FileContentData::ALLOWED_TYPE,
            file: new FileUrlData(
                file_data: 'https://arxiv.org/pdf/1706.03762',
                filename: 'document.pdf',
            ),
        );
        $textContentData = new TextContentData(
            type: TextContentData::ALLOWED_TYPE,
            text: 'Please summarize this document.',
        );
        $messageData = new MessageData(
            content: [
                $textContentData,
                $fileContentData,
            ],
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [$messageData],
            model: $this->model,
            plugins: $plugins,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = LaravelOpenRouter::chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_sends_image_aspect_ratio_for_image_generation_in_the_open_route_api_request()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                new MessageData(
                    content: 'Generate a beautiful sunset over mountains',
                    role: RoleType::USER,
                )
            ],
            model: 'google/gemini-2.5-flash-image-preview',
            modalities: ['image', 'text'],
            image_config: new ImageConfigData(
                aspect_ratio: '16:9'
            )
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['message']['images'] = [
            [
                'image_url' => [
                    'url' => 'https://example.com/generated-image-1.jpg'
                ]
            ],
        ];
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertNotNull(Arr::get($response->choices[0], 'message.images'));
        $images = Arr::get($response->choices[0], 'message.images');
        $this->assertIsArray($images);
        $this->assertNotEmpty($images);
    }

    #[Test]
    public function it_successfully_sends_audio_in_content_in_messages_in_the_open_route_api_request()
    {
        /* SETUP */
        $data = base64_encode('fake-audio-data'); // Simulated base64 audio data
        $audioContentData = new AudioContentData(
            type: AudioContentData::ALLOWED_TYPE, // it can only take input_audio for audio content
            input_audio: new InputAudioData(
                data: $data,
                format: AudioFormatType::MP3,
            ),
        );
        $messageData = new MessageData(
            content: [
                $audioContentData,
            ],
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_successfully_sends_multiple_text_content_in_messages_in_the_open_route_api_request()
    {
        /* SETUP */
        $textContentDataA = new TextContentData(
            type: TextContentData::ALLOWED_TYPE, // it can only take text for text content
            text: 'What is the result of 2+2?',
        );
        $textContentDataB = new TextContentData(
            type: TextContentData::ALLOWED_TYPE, // it can only take text for text content
            text: 'Now, multiply the result with 10.',
        );
        $messageData = new MessageData(
            content: [
                $textContentDataA, // First text content
                $textContentDataB, // Second text content requires result from first content
            ], // Text content is only for user role
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    /**
     * @deprecated - Please use if you set default model to a free one!
     */
    #[Test]
    public function it_successfully_makes_a_basic_chat_completion_open_route_api_request_when_model_is_not_set()
    {
        /* SETUP */
        $this->markTestSkipped('This test method is deprecated because if the default model is set to a non-free model,
         it might call a paid one. For the sake of compatibility, this method will not be removed.');
        // model is not set, so open router will use user default model
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            max_tokens: $this->maxTokens,
        );

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertInstanceOf(ResponseData::class, $response);
        $this->assertNotNull($response->id);
        $this->assertNotEquals($this->model, $response->model); // Not equal to defined model, instead uses some other model as default
        $this->assertEquals('chat.completion', $response->object);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_open_route_api_request_with_response_format_json_schema()
    {
        /* SETUP */
        $responseFormatData = new ResponseFormatData(
            type: 'json_schema',
            json_schema: [
                'name' => 'content',
                'strict' => true,
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => [
                            'type' => 'string',
                            'description' => 'article title'
                        ],
                        'story' => [
                            'type' => 'string',
                            'description' => 'article content',
                        ]
                    ],
                    'required' => ['title', 'story'],
                    'additionalProperties' => false
                ]
            ],
        );
        $responseBody = [
            'id' => 'gen-QcWgjEtiEDNHgomV2jjoQpCZlkRZ',
            'provider' => 'HuggingFace',
            'model' => $this->model,
            'object' => 'chat.completion',
            'created' => 1718888436,
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => RoleType::ASSISTANT,
                        'content' => '{
                             "title": "Sample name of the story",
                             "story": "Sample story"
                        }',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 23,
                'completion_tokens' => 100,
                'total_tokens' => 123,
                'cost' => 0.00000114,
                'prompt_tokens_details' => [
                    'cached_tokens' => 10,
                    'cache_write_tokens' => 15,
                    'audio_tokens' => 0,
                    'video_tokens' => 0,
                ],
                'completion_tokens_details' => [
                    'reasoning_tokens' => 30,
                    'audio_tokens' => 0,
                    'image_tokens' => 0,
                    'accepted_prediction_tokens' => 90,
                    'rejected_prediction_tokens' => 0,
                ],
            ],
        ];
        $provider = new ProviderPreferencesData(
            require_parameters: true,
        );
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: 'google/gemini-flash-1.5-exp',
            response_format: $responseFormatData,
            max_tokens: $this->maxTokens,
            provider: $provider,
        );
        $this->mockOpenRouter($responseBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_open_route_api_request_with_response_format()
    {
        /* SETUP */
        $responseFormatData = new ResponseFormatData(
            type: 'json_object'
        );
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            response_format: $responseFormatData,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_makes_a_basic_chat_completion_open_route_api_request_with_stop_parameter()
    {
        /* SETUP */
        $stop = ['bugs'];
        $content = 'Repeat this sentence: Function junction, where parameters meet, variables mingle, and bugs retreat.';
        $messageData = new MessageData(
            content: $content,
            role: RoleType::USER,
        );
        $chatData = new ChatData(
            messages: [
                $messageData,
            ],
            model: $this->model,
            stop: $stop,
            max_tokens: $this->maxTokens,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['finish_reason'] = 'bugs';
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
        $this->assertEquals('bugs', Arr::get($response->choices[0], 'finish_reason'));
    }

    #[Test]
    public function it_makes_cost_request_with_generation_id()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());
        $chatResponse = $this->api->chatRequest($chatData);
        $generationId = $chatResponse->id;
        sleep(3); // Pauses the script for 3 seconds just to make sure $generationId is generated
        $this->mockOpenRouter($this->mockBasicCostBody());

        /* EXECUTE */
        $response = $this->api->costRequest($generationId);

        /* ASSERT */
        $this->assertInstanceOf(CostResponseData::class, $response);
        $this->assertNotNull($response->id);
        $this->assertEquals($this->model, $response->model);
        $this->assertNotNull($response->total_cost);
        $this->assertNotNull($response->origin);
        $this->assertNotNull($response->streamed);
        $this->assertNotNull($response->cancelled);
        $this->assertNotNull($response->generation_time);
        $this->assertNotNull($response->created_at);
        $this->assertNotNull($response->provider_name);
        $this->assertNotNull($response->tokens_prompt);
        $this->assertNotNull($response->tokens_completion);
        $this->assertNotNull($response->native_tokens_prompt);
        $this->assertNotNull($response->native_tokens_completion);
        $this->assertNotNull($response->app_id);
        $this->assertNotNull($response->latency);
        $this->assertNotNull($response->usage);
    }

    #[Test]
    public function it_tests_if_to_array_for_cost_request_works_as_expected()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());
        $chatResponse = $this->api->chatRequest($chatData);
        $generationId = $chatResponse->id;
        $this->mockOpenRouter($this->mockBasicCostBody());

        /* EXECUTE */
        $response = $this->api->costRequest($generationId);

        /* ASSERT */
        $this->assertInstanceOf(CostResponseData::class, $response);
        $responseArray = $response->toArray();
        $this->assertArrayHasKey('id', $responseArray);
        $this->assertArrayHasKey('model', $responseArray);
        $this->assertArrayHasKey('total_cost', $responseArray);
        $this->assertArrayHasKey('origin', $responseArray);
        $this->assertArrayHasKey('streamed', $responseArray);
        $this->assertArrayHasKey('created_at', $responseArray);
        $this->assertArrayHasKey('cancelled', $responseArray);
        $this->assertArrayHasKey('generation_time', $responseArray);
        $this->assertArrayHasKey('provider_name', $responseArray);
        $this->assertArrayHasKey('tokens_prompt', $responseArray);
        $this->assertArrayHasKey('tokens_completion', $responseArray);
        $this->assertArrayHasKey('native_tokens_prompt', $responseArray);
        $this->assertArrayHasKey('native_tokens_completion', $responseArray);
        $this->assertArrayHasKey('app_id', $responseArray);
        $this->assertArrayHasKey('latency', $responseArray);
        $this->assertArrayHasKey('usage', $responseArray);
    }

    #[Test]
    public function it_makes_chat_completion_api_request_with_llm_parameters()
    {
        /* SETUP */
        $maxTokens = 250;
        $temperature = 1.2;
        $topP = 0.7;
        $topK = 1.2;
        $frequencyPenalty = 2;
        $presencePenalty = 1.2;
        $repetitionPenalty = 1;
        $seed = 2;
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $maxTokens,
            temperature: $temperature,
            top_p: $topP,
            top_k: $topK,
            frequency_penalty: $frequencyPenalty,
            presence_penalty: $presencePenalty,
            repetition_penalty: $repetitionPenalty,
            seed: $seed,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_makes_chat_completion_api_request_with_open_router_specific_parameters()
    {
        /* SETUP */
        $modelOpenchat = 'openchat/openchat-7b:free';
        $modelGryphe = 'gryphe/mythomist-7b:free';
        $transforms = ['middle-out']; // default for all models
        $models = [$this->model, $modelOpenchat, $modelGryphe];
        $route = RouteType::FALLBACK;
        $provider = new ProviderPreferencesData(
            allow_fallbacks: true,
            require_parameters: true,
            data_collection: DataCollectionType::ALLOW,
        );
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            max_tokens: $this->maxTokens,
            transforms: $transforms,
            models: $models,
            route: $route,
            provider: $provider,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertInstanceOf(ResponseData::class, $response);
        $this->assertNotNull($response->id);
        $this->assertEquals($this->model, $response->model); // Assert first model
        $this->assertEquals('chat.completion', $response->object);
        $this->assertNotNull($response->created);
        $this->assertNotNull($response->usage->prompt_tokens);
        $this->assertNotNull($response->usage->completion_tokens);
        $this->assertNotNull($response->usage->total_tokens);
        $this->assertNotNull($response->usage->cost);
        $this->assertNotNull($response->choices);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_makes_chat_completion_api_request_with_fallback_to_second_model_if_first_one_fails()
    {
        /* SETUP */
        $wrongModel = 'some/random/text:free';
        $modelGryphe = 'gryphe/mythomist-7b:free';
        $transforms = ['middle-out']; // default for all models
        $models = [$wrongModel, $modelGryphe, $this->model];
        $route = RouteType::FALLBACK;
        $provider = new ProviderPreferencesData(
            allow_fallbacks: true,
            require_parameters: true,
            data_collection: DataCollectionType::ALLOW,
        );
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            max_tokens: $this->maxTokens,
            transforms: $transforms,
            models: $models,
            route: $route,
            provider: $provider,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['model'] = $modelGryphe;
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertInstanceOf(ResponseData::class, $response);
        $this->assertNotNull($response->id);
        $this->assertEquals($modelGryphe, $response->model); // Assert second model when first model fails
        $this->assertEquals('chat.completion', $response->object);
        $this->assertNotNull($response->created);
        $this->assertNotNull($response->usage->prompt_tokens);
        $this->assertNotNull($response->usage->completion_tokens);
        $this->assertNotNull($response->usage->total_tokens);
        $this->assertNotNull($response->usage->cost);
        $this->assertNotNull($response->choices);
        $this->assertNotNull(Arr::get($response->choices[0], 'finish_reason'));
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_throws_xor_validation_exception_when_both_model_and_models_empty_in_chat_data()
    {
        /* SETUP */
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ChatData(
            messages: [
                $this->messageData,
            ],
            max_tokens: $this->maxTokens,
        );
    }

    #[Test]
    public function it_throws_xor_validation_exception_when_both_model_and_models_are_provided()
    {
        /* SETUP */
        $modelGryphe = 'gryphe/mythomist-7b:free';
        $models = [$modelGryphe, $this->model];
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            models: $models,
        );
    }

    #[Test]
    public function it_throws_validation_exception_when_NOT_ALLOWED_value_is_sent_for_route()
    {
        /* SETUP */
        $route = 'random'; // We have #[AllowedValues([RouteType::FALLBACK])]
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            route: $route,
        );
    }

    #[Test]
    public function it_makes_chat_completion_with_tool_definition()
    {
        /* SETUP */
        $tools = [
            new ToolCallData(
                type: 'function',
                function: new FunctionData(
                    name: 'getWeather',
                    description: 'Get the current weather for a location',
                    parameters: [
                        'type' => 'object',
                        'properties' => [
                            'location' => [
                                'type' => 'string',
                                'description' => 'The city name',
                            ],
                        ],
                        'required' => ['location'],
                    ],
                ),
            ),
        ];
        $chatData = new ChatData(
            messages: [
                new MessageData(
                    content: 'What is the weather like in Tokyo?',
                    role: RoleType::USER,
                ),
            ],
            model: 'mistralai/devstral-2512:free',
            max_tokens: $this->maxTokens,
            tool_choice: ToolChoiceType::AUTO,
            tools: $tools,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['message']['content'] = null;
        $mockBody['choices'][0]['message']['tool_calls'] = [
            [
                'id' => 'call_7F3kP9',
                'type' => 'function',
                'function' => [
                    'name' => 'getWeather',
                    'arguments' => '{"location": "Tokyo"}',
                ],
            ],
        ];
        $mockBody['choices'][0]['finish_reason'] = 'tool_calls';
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.tool_calls'));
        $this->assertEquals('getWeather', Arr::get($response->choices[0], 'message.tool_calls.0.function.name'));
        $this->assertEquals('{"location": "Tokyo"}', Arr::get($response->choices[0], 'message.tool_calls.0.function.arguments'));
        $this->assertEquals('call_7F3kP9', Arr::get($response->choices[0], 'message.tool_calls.0.id'));
        $this->assertEquals('tool_calls', Arr::get($response->choices[0], 'finish_reason'));
    }

    #[Test]
    public function it_sends_tool_result_back_to_llm_and_gets_final_response()
    {
        /* SETUP */
        $toolCallId = 'call_7F3kP9';
        $userMessage = new MessageData(
            content: 'What is the weather like in Tokyo?',
            role: RoleType::USER,
        );
        $assistantToolCallMessage = new MessageData(
            role: RoleType::ASSISTANT,
            tool_calls: [
                new ToolCallData(
                    id: $toolCallId,
                    type: 'function',
                    function: new FunctionData(
                        name: 'getWeather',
                        arguments: '{"location": "Tokyo"}',
                        description: 'Get weather',
                        parameters: [],
                    ),
                ),
            ],
        );
        $toolResponseMessage = new MessageData(
            content: json_encode([
                'temperature' => '22°C',
                'condition' => 'Sunny',
            ]),
            role: RoleType::TOOL,
            tool_call_id: $toolCallId,
        );
        $chatData = new ChatData(
            messages: [
                $userMessage,
                $assistantToolCallMessage,
                $toolResponseMessage,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $mockBody = $this->mockBasicBody();
        $mockBody['choices'][0]['message']['content'] = 'The weather in Tokyo is currently 22°C and Sunny.';
        $this->mockOpenRouter($mockBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
        $this->assertStringContainsString('22°C', Arr::get($response->choices[0], 'message.content'));
        $this->assertStringContainsString('Sunny', Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_throws_validation_exception_when_NOT_ALLOWED_value_is_sent_for_tool_choice()
    {
        /* SETUP */
        $toolChoice = 'random'; // We have #[AllowedValues([ToolChoiceType::AUTO, ToolChoiceType::NONE])]
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            tool_choice: $toolChoice,
        );
    }

    #[Test]
    public function it_makes_a_limit_open_route_api_request_and_gets_rate_limit_and_credit_left_on_api_key()
    {
        /* SETUP */
        $this->mockOpenRouter($this->mockBasicLimitBody());

        /* EXECUTE */
        $response = $this->api->limitRequest();

        /* ASSERT */
        $this->assertInstanceOf(LimitResponseData::class, $response);
        $this->assertNotNull($response->label);
        $this->assertNotNull($response->usage);
        $this->assertNotNull($response->is_free_tier);
        $this->assertNotNull($response->limit);
        $this->assertNotNull($response->limit_remaining);
        $this->assertNotNull($response->rate_limit);
        $this->assertNotNull($response->rate_limit->requests);
        $this->assertNotNull($response->rate_limit->interval);
    }

    #[Test]
    public function it_tests_if_to_array_for_limit_request_working_as_expected()
    {
        /* SETUP */
        $this->mockOpenRouter($this->mockBasicLimitBody());

        /* EXECUTE */
        $response = $this->api->limitRequest();

        /* ASSERT */
        $this->assertInstanceOf(LimitResponseData::class, $response);
        $responseArray = $response->toArray();
        $this->assertIsArray($responseArray);
        $this->assertArrayHasKey('label', $responseArray);
        $this->assertArrayHasKey('usage', $responseArray);
        $this->assertArrayHasKey('is_free_tier', $responseArray);
        $this->assertArrayHasKey('limit', $responseArray);
        $this->assertArrayHasKey('limit_remaining', $responseArray);
        $this->assertArrayHasKey('rate_limit', $responseArray);
        $this->assertIsArray($responseArray['rate_limit']);
    }

    #[Test]
    public function it_makes_a_open_route_api_request_by_using_facade()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = LaravelOpenRouter::chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
    }

    #[Test]
    public function it_returns_error_data_when_response_is_null()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $mockResponse = new Response(200, [], '');
        $this->mock(ClientInterface::class, function (MockInterface $mock) use ($mockResponse) {
            $mock->shouldReceive('request')
                ->once()
                ->andReturn($mockResponse);
        });

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertInstanceOf(ErrorData::class, $response);
        $this->assertEquals(500, $response->code);
        $this->assertEquals('Empty response from OpenRouter API.', $response->message);
    }

    #[Test]
    public function it_returns_error_data_when_api_returns_error_response()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
        );
        $errorBody = [
            'error' => [
                'message' => 'Provider returned error',
                'code' => 502,
                'metadata' => [
                    'raw' => '{"id": "oTAvmmE-37", "error": {"message": "Internal server error", "type": "server_error"}}',
                    'provider_name' => 'Together',
                ],
            ],
            'user_id' => 'user_32kXS7KA',
        ];
        $this->mockOpenRouter($errorBody);

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertInstanceOf(ErrorData::class, $response);
        $this->assertEquals(502, $response->code);
        $this->assertEquals('Provider returned error', $response->message);
        $this->assertNotNull($response->metadata);
        $this->assertIsArray($response->metadata);
        $this->assertArrayHasKey('provider_name', $response->metadata);
        $this->assertEquals('Together', $response->metadata['provider_name']);
        $this->assertArrayHasKey('raw', $response->metadata);
    }

    #[Test]
    public function it_creates_provider_preferences_with_all_extended_parameters()
    {
        /* SETUP */
        $provider = new ProviderPreferencesData(
            allow_fallbacks: true,
            require_parameters: true,
            data_collection: DataCollectionType::DENY,
            order: ['openai', 'anthropic'],
            zdr: true,
            enforce_distillable_text: false,
            only: ['openai'],
            ignore: ['anthropic'],
            quantizations: [QuantizationType::FP16, QuantizationType::BF16],
            sort: ProviderSortType::PRICE,
            preferred_min_throughput: 100.0,
            preferred_max_latency: 2.5,
            max_price: new MaxPriceData(
                prompt: 0.001,
                completion: 0.002,
            ),
        );

        /* ASSERT */
        $array = $provider->convertToArray();
        $this->assertTrue($array['allow_fallbacks']);
        $this->assertTrue($array['require_parameters']);
        $this->assertEquals('deny', $array['data_collection']);
        $this->assertEquals(['openai', 'anthropic'], $array['order']);
        $this->assertTrue($array['zdr']);
        $this->assertFalse($array['enforce_distillable_text']);
        $this->assertEquals(['openai'], $array['only']);
        $this->assertEquals(['anthropic'], $array['ignore']);
        $this->assertEquals([QuantizationType::FP16, QuantizationType::BF16], $array['quantizations']);
        $this->assertEquals('price', $array['sort']);
        $this->assertEquals(100.0, $array['preferred_min_throughput']);
        $this->assertEquals(2.5, $array['preferred_max_latency']);
        $this->assertEquals(['prompt' => 0.001, 'completion' => 0.002], $array['max_price']);
    }

    #[Test]
    public function it_creates_provider_preferences_with_sort_object()
    {
        /* SETUP */
        $provider = new ProviderPreferencesData(
            sort: new ProviderSortData(
                by: ProviderSortType::THROUGHPUT,
                partition: true,
            ),
        );

        /* ASSERT */
        $array = $provider->convertToArray();
        $this->assertEquals(['by' => 'throughput', 'partition' => true], $array['sort']);
    }

    #[Test]
    public function it_creates_provider_preferences_with_percentile_throughput_and_latency()
    {
        /* SETUP */
        $provider = new ProviderPreferencesData(
            preferred_min_throughput: new PercentileData(
                p50: 100.0,
                p90: 50.0,
            ),
            preferred_max_latency: new PercentileData(
                p50: 1.0,
                p75: 2.0,
                p90: 3.0,
                p99: 5.0,
            ),
        );

        /* ASSERT */
        $array = $provider->convertToArray();
        $this->assertEquals(['p50' => 100.0, 'p90' => 50.0], $array['preferred_min_throughput']);
        $this->assertEquals(['p50' => 1.0, 'p75' => 2.0, 'p90' => 3.0, 'p99' => 5.0], $array['preferred_max_latency']);
    }

    #[Test]
    public function it_creates_max_price_data_and_filters_null_values()
    {
        /* SETUP */
        $maxPrice = new MaxPriceData(
            prompt: 0.001,
            image: 0.05,
        );

        /* ASSERT */
        $array = $maxPrice->convertToArray();
        $this->assertEquals(0.001, $array['prompt']);
        $this->assertEquals(0.05, $array['image']);
        $this->assertArrayNotHasKey('completion', $array);
        $this->assertArrayNotHasKey('request', $array);
    }

    #[Test]
    public function it_throws_validation_exception_when_NOT_ALLOWED_value_is_sent_for_sort()
    {
        /* SETUP */
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ProviderPreferencesData(
            sort: 'invalid_sort_value',
        );
    }

    #[Test]
    public function it_throws_validation_exception_when_NOT_ALLOWED_value_is_sent_for_data_collection()
    {
        /* SETUP */
        $this->expectException(OpenRouterValidationException::class);

        /* EXECUTE */
        new ProviderPreferencesData(
            data_collection: 'invalid_value',
        );
    }

    #[Test]
    public function it_makes_chat_completion_with_extended_provider_preferences()
    {
        /* SETUP */
        $provider = new ProviderPreferencesData(
            allow_fallbacks: true,
            require_parameters: true,
            data_collection: DataCollectionType::ALLOW,
            ignore: ['anthropic'],
            quantizations: [QuantizationType::FP16],
            sort: ProviderSortType::PRICE,
            preferred_max_latency: 5.0,
            max_price: new MaxPriceData(
                prompt: 0.001,
                completion: 0.002,
            ),
        );
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            provider: $provider,
        );
        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->generalTestAssertions($response);
        $this->assertEquals(RoleType::ASSISTANT, Arr::get($response->choices[0], 'message.role'));
        $this->assertNotNull(Arr::get($response->choices[0], 'message.content'));
    }

    #[Test]
    public function it_filters_null_values_in_provider_preferences_convert_to_array()
    {
        /* SETUP */
        $provider = new ProviderPreferencesData(
            allow_fallbacks: true,
            zdr: true,
        );

        /* ASSERT */
        $array = $provider->convertToArray();
        $this->assertCount(2, $array);
        $this->assertArrayHasKey('allow_fallbacks', $array);
        $this->assertArrayHasKey('zdr', $array);
        $this->assertArrayNotHasKey('require_parameters', $array);
        $this->assertArrayNotHasKey('data_collection', $array);
        $this->assertArrayNotHasKey('order', $array);
        $this->assertArrayNotHasKey('ignore', $array);
        $this->assertArrayNotHasKey('only', $array);
        $this->assertArrayNotHasKey('enforce_distillable_text', $array);
        $this->assertArrayNotHasKey('quantizations', $array);
        $this->assertArrayNotHasKey('sort', $array);
        $this->assertArrayNotHasKey('preferred_min_throughput', $array);
        $this->assertArrayNotHasKey('preferred_max_latency', $array);
        $this->assertArrayNotHasKey('max_price', $array);
    }

    #[Test]
    public function it_sends_cache_control_in_request_body()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            cache_control: new CacheControlData(
                type: CacheControlData::ALLOWED_TYPE,
                ttl: '1h',
            )
        );

        $payload = $chatData->convertToArray();

        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertArrayHasKey('cache_control', $payload);
        $this->assertEquals(['type' => 'ephemeral', 'ttl' => '1h'], $payload['cache_control']);
        $this->generalTestAssertions($response);
    }

    #[Test]
    public function it_sends_session_id_in_request_body()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            session_id: 'test-session-id'
        );

        $payload = $chatData->convertToArray();

        $this->mockOpenRouter($this->mockBasicBody());

        /* EXECUTE */
        $response = $this->api->chatRequest($chatData);

        /* ASSERT */
        $this->assertArrayHasKey('session_id', $payload);
        $this->assertEquals('test-session-id', $payload['session_id']);
        $this->generalTestAssertions($response);
    }

    #[Test]
    public function it_serializes_debug_options_in_chat_data_payload()
    {
        /* SETUP */
        $chatData = new ChatData(
            messages: [
                $this->messageData,
            ],
            model: $this->model,
            max_tokens: $this->maxTokens,
            debug: new DebugData(
                echo_upstream_body: true
            )
        );

        $payload = $chatData->convertToArray();

        /* ASSERT */
        $this->assertArrayHasKey('debug', $payload);
        $this->assertEquals(['echo_upstream_body' => true], $payload['debug']);
    }
}
