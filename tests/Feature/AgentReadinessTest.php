<?php

namespace Tests\Feature;

use Tests\TestCase;

class AgentReadinessTest extends TestCase
{
    public function test_agents_asking_for_markdown_get_the_site_summary_instead_of_the_login_redirect(): void
    {
        $this->get('/', ['Accept' => 'text/markdown, text/plain;q=0.5'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('# Onda', false)
            ->assertSee(route('about'), false);
    }

    public function test_browsers_still_get_the_login_page_with_a_link_header_to_llms_txt(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertHeader('Link', '<'.url('/llms.txt').'>; rel="alternate"; type="text/markdown"')
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="'.route('login').'">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee(route('terms'), false);
    }

    public function test_the_sitemap_lists_the_public_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('about').'</loc>', false)
            ->assertSee('<loc>'.route('register').'</loc>', false);
    }

    public function test_the_public_pages_load_without_an_account(): void
    {
        foreach (['about', 'contact', 'terms', 'llms'] as $name) {
            $this->get(route($name))->assertOk();
        }
    }
}
