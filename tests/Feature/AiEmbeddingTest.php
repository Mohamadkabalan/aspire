<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Services\AiService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiEmbeddingTest extends TestCase
{
    public function test_embedding_text_combines_the_searchable_fields(): void
    {
        $book = new Book([
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'genre' => 'Science Fiction',
            'description' => 'A desert planet.',
        ]);

        $this->assertSame(
            "Dune\nby Frank Herbert\nGenre: Science Fiction\nA desert planet.",
            app(AiService::class)->embeddingText($book),
        );
    }

    public function test_get_embedding_calls_the_embeddings_endpoint(): void
    {
        config(['openai.api_key' => 'test-key']);
        Http::fake(['api.openai.com/v1/embeddings' => Http::response(['data' => [['embedding' => [0.1, 0.2, 0.3]]]])]);

        $vector = app(AiService::class)->getEmbedding('space opera');

        $this->assertSame([0.1, 0.2, 0.3], $vector);
        Http::assertSent(fn ($request) => $request['model'] === 'text-embedding-3-small'
            && $request['input'] === 'space opera'
            && $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_nothing_is_sent_without_an_api_key(): void
    {
        config(['openai.api_key' => null]);
        Http::fake();
        $ai = app(AiService::class);

        $this->assertFalse($ai->isConfigured());
        $this->assertSame([], $ai->getEmbedding('anything'));
        $this->assertSame([], $ai->semanticSearchBookIds('anything'));
        $this->assertFalse($ai->embedBook(new Book(['title' => 'Dune'])));
        Http::assertNothingSent();
    }

    public function test_unchanged_books_are_not_re_embedded(): void
    {
        config(['openai.api_key' => 'test-key']);
        Http::fake();
        $ai = app(AiService::class);
        $book = new Book(['title' => 'Dune', 'author' => 'Frank Herbert']);
        $book->forceFill([
            'embedding' => [0.1, 0.2],
            'embedding_hash' => sha1('text-embedding-3-small|'.$ai->embeddingText($book)),
        ]);

        $this->assertFalse($ai->embedBook($book));
        Http::assertNothingSent();
    }
}
