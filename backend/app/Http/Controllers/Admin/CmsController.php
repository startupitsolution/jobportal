<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Blog;
use App\Models\CareerResource;
use App\Models\ContactEnquiry;
use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\NewsletterSubscriber;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CmsController extends Controller
{
    // ── Homepage sections ───────────────────────────────────────────
    public function homepageSections()
    {
        $sections = HomepageSection::orderBy('sort_order')->get();
        return view('admin.cms.homepage-sections', compact('sections'));
    }

    public function toggleSection(HomepageSection $section)
    {
        $section->update(['is_enabled' => !$section->is_enabled]);
        return back()->with('success', 'Section ' . ($section->is_enabled ? 'enabled' : 'disabled') . '.');
    }

    public function updateSection(Request $request, HomepageSection $section)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'platform' => 'required|in:web,app,both',
            'limit' => 'nullable|integer|min:1|max:50',
            'background_image' => 'nullable|image|max:4096',
            'remove_background' => 'nullable|boolean',
            'stat_hires' => 'nullable|string|max:30',
            'stat_companies' => 'nullable|string|max:30',
            'stat_candidates' => 'nullable|string|max:30',
            // Hero-specific fields
            'heading' => 'nullable|string|max:200',
            'subheading' => 'nullable|string|max:500',
            'badge' => 'nullable|string|max:80',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'mobile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_hero_image' => 'nullable|boolean',
            'remove_mobile_image' => 'nullable|boolean',
            'image_alt' => 'nullable|string|max:150',
            'show_search' => 'nullable|boolean',
            'show_popular' => 'nullable|boolean',
            'cta_text' => 'nullable|string|max:60',
            'cta_link' => 'nullable|string|max:500',
        ]);

        $config = $section->config ?? [];
        $config['limit'] = $data['limit'] ?? ($config['limit'] ?? 8);

        if ($request->hasFile('background_image')) {
            if (!empty($config['background_image'])) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($config['background_image']);
            }
            $config['background_image'] = $request->file('background_image')->store('homepage', 'public');
        } elseif ($request->boolean('remove_background')) {
            if (!empty($config['background_image'])) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($config['background_image']);
            }
            unset($config['background_image']);
        }

        // Hero section: persist visual + behaviour config
        if ($section->key === 'hero') {
            foreach (['badge', 'heading', 'subheading', 'image_alt', 'cta_text', 'cta_link'] as $hk) {
                $val = trim((string) ($data[$hk] ?? ''));
                if ($val !== '') { $config[$hk] = $val; } else { unset($config[$hk]); }
            }
            $config['show_search'] = $request->boolean('show_search') ? '1' : '0';
            $config['show_popular'] = $request->boolean('show_popular') ? '1' : '0';

            foreach (['hero_image' => 'remove_hero_image', 'mobile_image' => 'remove_mobile_image'] as $field => $rmFlag) {
                if ($request->hasFile($field)) {
                    if (!empty($config[$field])) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($config[$field]);
                    }
                    $config[$field] = $request->file($field)->store('homepage/hero', 'public');
                } elseif ($request->boolean($rmFlag)) {
                    if (!empty($config[$field])) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($config[$field]);
                    }
                    unset($config[$field]);
                }
            }
        }

        foreach (['stat_hires', 'stat_companies', 'stat_candidates'] as $sk) {
            $val = trim((string) ($data[$sk] ?? ''));
            if ($val !== '') {
                $config[$sk] = $val;
            } else {
                unset($config[$sk]);
            }
        }
        $section->update([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'platform' => $data['platform'],
            'config' => $config,
        ]);
        return back()->with('success', 'Section updated.');
    }

    public function reorderSections(Request $request)
    {
        foreach ((array) $request->input('order', []) as $item) {
            HomepageSection::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }
        return response()->json(['success' => true]);
    }

    // ── Banners ─────────────────────────────────────────────────────
    public function banners()
    {
        $banners = Banner::orderBy('placement')->orderBy('sort_order')->get();
        return view('admin.cms.banners', compact('banners'));
    }

    public function storeBanner(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'placement' => 'required|in:web_hero,web_sidebar,app_home,app_category',
            'image' => 'required|image|max:4096',
            'link_url' => 'nullable|url|max:500',
            'sort_order' => 'nullable|integer',
        ]);
        $data['image'] = $request->file('image')->store('banners', 'public');
        Banner::create($data + ['is_active' => true]);
        return back()->with('success', 'Banner added.');
    }

    public function updateBanner(Request $request, Banner $banner)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'link_url' => 'nullable|url|max:500',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
            'image' => 'nullable|image|max:4096',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('banners', 'public');
        }
        $banner->update($data);
        return back()->with('success', 'Banner updated.');
    }

    public function destroyBanner(Banner $banner)
    {
        $banner->delete();
        return back()->with('success', 'Banner deleted.');
    }

    // ── Blogs ───────────────────────────────────────────────────────
    public function blogs()
    {
        $blogs = Blog::latest()->paginate(15);
        return view('admin.cms.blogs.index', compact('blogs'));
    }

    public function createBlog()
    {
        return view('admin.cms.blogs.form', ['blog' => new Blog()]);
    }

    public function storeBlog(Request $request)
    {
        $data = $this->validatedBlog($request);
        $data['slug'] = Str::slug($data['title']);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('blog-covers', 'public');
        }
        $data['author_id'] = auth()->id();
        if ($data['status'] === 'published') $data['published_at'] = now();
        Blog::create($data);
        return redirect()->route('admin.cms.blogs.index')->with('success', 'Blog published.');
    }

    public function editBlog(Blog $blog)
    {
        return view('admin.cms.blogs.form', compact('blog'));
    }

    public function updateBlog(Request $request, Blog $blog)
    {
        $data = $this->validatedBlog($request);
        $data['slug'] = Str::slug($data['title']);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('blog-covers', 'public');
        }
        if ($data['status'] === 'published' && !$blog->published_at) $data['published_at'] = now();
        $blog->update($data);
        return redirect()->route('admin.cms.blogs.index')->with('success', 'Blog updated.');
    }

    public function destroyBlog(Blog $blog)
    {
        $blog->delete();
        return back()->with('success', 'Blog deleted.');
    }

    // ── FAQs ────────────────────────────────────────────────────────
    public function faqs()
    {
        $faqs = Faq::orderBy('category')->orderBy('sort_order')->paginate(20);
        return view('admin.cms.faqs', compact('faqs'));
    }

    public function storeFaq(Request $request)
    {
        $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:5000',
            'category' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer',
        ]);
        Faq::create($request->only('question', 'answer', 'category', 'sort_order') + ['is_active' => true]);
        return back()->with('success', 'FAQ added.');
    }

    public function updateFaq(Request $request, Faq $faq)
    {
        $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:5000',
        ]);
        $faq->update($request->only('question', 'answer', 'category', 'sort_order'));
        return back()->with('success', 'FAQ updated.');
    }

    public function destroyFaq(Faq $faq)
    {
        $faq->delete();
        return back()->with('success', 'FAQ deleted.');
    }

    // ── Testimonials ────────────────────────────────────────────────
    public function testimonials()
    {
        $testimonials = Testimonial::orderBy('sort_order')->paginate(15);
        return view('admin.cms.testimonials', compact('testimonials'));
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'designation' => 'nullable|string|max:100',
            'company' => 'nullable|string|max:100',
            'content' => 'required|string|max:1000',
            'rating' => 'nullable|integer|min:1|max:5',
            'avatar' => 'nullable|image|max:1024',
        ]);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('testimonials', 'public');
        }
        Testimonial::create($data + ['is_active' => true]);
        return back()->with('success', 'Testimonial added.');
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'designation' => 'nullable|string|max:100',
            'company' => 'nullable|string|max:100',
            'content' => 'required|string|max:1000',
            'rating' => 'nullable|integer|min:1|max:5',
            'is_active' => 'boolean',
        ]);
        $testimonial->update($data);
        return back()->with('success', 'Testimonial updated.');
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        $testimonial->delete();
        return back()->with('success', 'Testimonial deleted.');
    }

    // ── Career resources ────────────────────────────────────────────
    public function careerResources()
    {
        $resources = CareerResource::orderBy('category')->orderBy('sort_order')->paginate(20);
        return view('admin.cms.resources', compact('resources'));
    }

    public function storeResource(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => 'required|in:career,interview,resume,salary,general',
            'content' => 'required|string',
            'sort_order' => 'nullable|integer',
        ]);
        CareerResource::create($data + ['slug' => Str::slug($data['title']), 'is_active' => true]);
        return back()->with('success', 'Resource added.');
    }

    public function updateResource(Request $request, CareerResource $resource)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => 'required|in:career,interview,resume,salary,general',
            'content' => 'required|string',
            'is_active' => 'boolean',
        ]);
        $resource->update($data);
        return back()->with('success', 'Resource updated.');
    }

    public function destroyResource(CareerResource $resource)
    {
        $resource->delete();
        return back()->with('success', 'Resource deleted.');
    }

    // ── Newsletter & enquiries ──────────────────────────────────────
    public function newsletterSubscribers()
    {
        $subscribers = NewsletterSubscriber::latest()->paginate(25);
        return view('admin.cms.newsletter', compact('subscribers'));
    }

    public function contactEnquiries()
    {
        $enquiries = ContactEnquiry::latest()->paginate(20);
        return view('admin.cms.enquiries', compact('enquiries'));
    }

    public function updateEnquiryStatus(Request $request, ContactEnquiry $enquiry)
    {
        $request->validate(['status' => 'required|in:new,read,replied,closed']);
        $enquiry->update(['status' => $request->status]);
        return back()->with('success', 'Enquiry status updated.');
    }

    private function validatedBlog(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:200',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'category' => 'nullable|string|max:50',
            'status' => 'required|in:draft,published',
            'is_featured' => 'boolean',
            'cover_image' => 'nullable|image|max:4096',
        ]);
    }
}
