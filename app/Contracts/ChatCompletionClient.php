<?php

namespace App\Contracts;

/**
 * Transport for an OpenAI-compatible Chat Completions endpoint.
 *
 * Implementations return the decoded response body in the Chat Completions shape
 * (`choices[0].message` with `content` and/or `tool_calls`), or null when the call failed.
 */
interface ChatCompletionClient
{
    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options  extra request fields (e.g. response_format, max_tokens)
     * @return array<string, mixed>|null
     */
    public function complete(array $messages, array $tools, array $options = []): ?array;
}
