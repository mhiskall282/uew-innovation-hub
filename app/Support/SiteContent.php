<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Every editable piece of text on the public website, in one registry.
 *
 * Staff with `pages.manage` edit these on Workspace > Website content. Values
 * are stored through SettingsService (cached, audited); an empty value falls
 * back to the default below, so a page never shows a blank heading.
 *
 * To make new text editable: add an entry here, then print it in the view with
 * {{ site_content('the.key') }}. Nothing else is needed.
 */
final class SiteContent
{
    public const TEXT = 'text';

    public const TEXTAREA = 'textarea';

    private const TEXT_MAX = 160;

    private const TEXTAREA_MAX = 600;

    /** @return array<string, array{label: string, description: string}> page key => heading on the editor */
    public static function pages(): array
    {
        return [
            'home' => ['label' => 'Homepage', 'description' => 'The banner, section headings and the call to action at the bottom.'],
            'focus' => ['label' => 'Focus areas', 'description' => 'The short description under each focus area on the homepage.'],
            'programmes' => ['label' => 'Programmes page', 'description' => 'The heading and introduction on /programmes.'],
            'projects' => ['label' => 'Projects page', 'description' => 'The heading and introduction on /projects.'],
            'publications' => ['label' => 'Publications page', 'description' => 'The heading and introduction on /publications.'],
            'news' => ['label' => 'News page', 'description' => 'The heading and introduction on /news.'],
            'gallery' => ['label' => 'Gallery page', 'description' => 'The heading and introduction on /gallery.'],
            'partners' => ['label' => 'Partners page', 'description' => 'The heading and introduction on /partners.'],
            'community' => ['label' => 'Community page', 'description' => 'The heading and introduction on /community.'],
            'contact' => ['label' => 'Contact page', 'description' => 'The heading, introduction and the message shown after sending.'],
            'footer' => ['label' => 'Footer', 'description' => 'The text about the Hub at the bottom of every page.'],
        ];
    }

    /** @return array<string, array{page: string, label: string, type: string, default: string, max: int}> */
    public static function fields(): array
    {
        $fields = [
            'hero_eyebrow' => ['home', 'Banner: small line above the title', self::TEXT, 'University of Education, Winneba'],
            'hero_title' => ['home', 'Banner: main title', self::TEXT, 'Research that changes how Ghana teaches and learns'],
            'hero_subtitle' => ['home', 'Banner: introduction', self::TEXTAREA, 'The UEW Innovation Hub funds and supports projects by our researchers, students and partners, from STEM classrooms to clean water for coastal communities.'],
            'home.programmes_title' => ['home', 'Opportunities section: heading', self::TEXT, 'Open opportunities'],
            'home.programmes_intro' => ['home', 'Opportunities section: introduction', self::TEXTAREA, 'Grants, fellowships, incubation, training and events from the Hub. Create a free account to apply.'],
            'home.focus_title' => ['home', 'Focus areas section: heading', self::TEXT, 'Six focus areas'],
            'home.focus_intro' => ['home', 'Focus areas section: introduction', self::TEXTAREA, "Every project the Hub supports sits in one of these areas, chosen for where UEW's expertise in education can do the most good."],
            'home.projects_title' => ['home', 'Projects section: heading', self::TEXT, 'Current projects'],
            'home.news_title' => ['home', 'News section: heading', self::TEXT, 'Latest news'],
            'home.publications_title' => ['home', 'Publications section: heading', self::TEXT, 'Publications'],
            'home.gallery_title' => ['home', 'Gallery section: heading', self::TEXT, 'Moments from the Hub'],
            'home.partners_title' => ['home', 'Partners strip: heading', self::TEXT, 'Working with'],
            'cta_title' => ['home', 'Call to action: heading', self::TEXT, 'Have an idea that could improve education or your community?'],
            'cta_text' => ['home', 'Call to action: text', self::TEXTAREA, 'Create a free account to apply for grants, fellowships, incubation and training. Every application is reviewed by an academic panel and you can follow its progress online.'],
            'footer_about' => ['footer', 'About the Hub (footer)', self::TEXTAREA, 'We support researchers, students and partners at the University of Education, Winneba to turn ideas into projects that improve teaching, learning and communities across Ghana.'],
            'contact.success_title' => ['contact', 'After sending: heading', self::TEXT, 'Message sent'],
            'contact.success_text' => ['contact', 'After sending: text', self::TEXTAREA, 'Thank you for contacting the UEW Innovation Hub. A member of the team will reply by email.'],
        ];

        foreach (self::focusAreaDefaults() as $area => $text) {
            $fields['focus.'.$area] = ['focus', $area, self::TEXT, $text];
        }

        foreach (self::listingPageDefaults() as $page => [$eyebrow, $title, $intro]) {
            $label = self::pages()[$page]['label'];
            $fields["{$page}.eyebrow"] = [$page, "{$label}: small line above the title", self::TEXT, $eyebrow];
            $fields["{$page}.title"] = [$page, "{$label}: title", self::TEXT, $title];
            $fields["{$page}.intro"] = [$page, "{$label}: introduction", self::TEXTAREA, $intro];
        }

        return array_map(fn (array $f) => [
            'page' => $f[0],
            'label' => $f[1],
            'type' => $f[2],
            'default' => $f[3],
            'max' => $f[2] === self::TEXT ? self::TEXT_MAX : self::TEXTAREA_MAX,
        ], $fields);
    }

    /** @return array<string, string> key => default text */
    public static function defaults(): array
    {
        return array_map(fn (array $field) => $field['default'], self::fields());
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> page => [eyebrow, title, intro] */
    private static function listingPageDefaults(): array
    {
        return [
            'programmes' => ['Opportunities', 'Programmes', 'Grants, fellowships, incubation, competitions, training and events. Create a free account to apply and follow your application online.'],
            'projects' => ['Portfolio', 'Projects', 'Projects led by UEW researchers with funding and support from the Innovation Hub and our partners.'],
            'publications' => ['Library', 'Publications', 'Research papers, policy briefs, newsletters and reports from the Hub and its projects.'],
            'news' => ['Newsroom', 'News and stories', 'News, stories and announcements from the UEW Innovation Hub.'],
            'gallery' => ['Gallery', 'Moments from the Hub', 'Photos from our pitch days, bootcamps, workshops and community projects.'],
            'partners' => ['Collaboration', 'Our partners', 'Funders, government agencies, institutions and industry partners working with the Hub.'],
            'community' => ['Community', 'Innovators of the Hub', 'The most active members of the Hub community: winners, alumni, mentors and incubatees.'],
            'contact' => ['Contact', 'Get in touch', 'Questions about projects, partnerships, funding or media? Send us a message and the team will reply by e-mail.'],
        ];
    }

    /** @return array<string, string> */
    private static function focusAreaDefaults(): array
    {
        return [
            'STEM' => 'Science, robotics and maths teaching that works in Ghanaian classrooms.',
            'Educational Tech' => 'Digital tools and local-language AI for teachers and learners.',
            'Agriculture' => 'Climate-smart farming and agri-tech for youth employment.',
            'Inclusive Education' => 'Assistive technology and courseware for learners with disabilities.',
            'Digital Humanities' => 'Preserving and teaching Ghanaian languages, history and culture.',
            'Community Outreach' => 'Clean water, health and enterprise projects with local communities.',
        ];
    }
}
