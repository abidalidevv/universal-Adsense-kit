<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 14 niche blueprints + Custom Niche engine + 3 structural offline page variants.
 */
class UASK_Niche_Blueprints {

    /**
     * Return full niche catalog.
     *
     * @return array
     */
    public static function get_niches() {
        return array(
            'education' => array(
                'label'        => 'Education, Scholarships & Jobs',
                'sub_example'  => 'e.g. Fully funded graduate scholarships in Europe, or Provincial exam study plans',
                'palettes'     => array( 'ocean-editorial', 'emerald-trust' ),
                'font'         => 'editorial-serif',
                'taglines'     => array(
                    'Study & Scholarship Guides',
                    'Clear Career Pathway Notes',
                    'Exam Prep & Careers',
                ),
                'ymyl'         => 'high',
                'disclaimer'   => 'This website is an independent informational resource and is not affiliated with, endorsed by, or acting on behalf of any university, scholarship board, testing agency, or government ministry. Admission criteria, deadlines, eligibility rules, and salary scales change periodically — always verify official notices on the issuing institution\'s website before submitting applications or fees.',
                'categories'   => array(
                    'Scholarships'       => 'Guides on eligibility, documentation, and timelines for merit and need-based scholarships.',
                    'Study Tips'         => 'Practical learning routines, note-taking methods, and time management techniques.',
                    'Exam Preparation'   => 'Syllabus breakdowns, revision plans, and preparation strategies for competitive exams.',
                    'Jobs & Careers'     => 'Career planning guides, resume tips, interview preparation, and job application advice.',
                    'Admissions'         => 'Step-by-step admission checklists, statement of purpose guidance, and deadlines.',
                    'Online Courses'     => 'Skill-building courses, certifications, and self-paced learning pathways.',
                    'University Guides'  => 'Campus programs, degree comparisons, and higher-education planning.',
                    'Internships'        => 'Finding, applying for, and making the most of student and graduate internships.',
                    'Career Guidance'    => 'Long-term career transitions, portfolio advice, and workplace readiness.',
                    'Academic Writing'   => 'Essay structure, research citations, and academic communication tips.',
                    'Language Learning'  => 'Practical fluency plans, IELTS/TOEFL prep, and vocabulary routines.',
                    'Resume & Interviews'=> 'ATS-friendly resumes, cover letters, and common interview answers.',
                    'Research & Theses'  => 'Topic selection, literature reviews, and citation management.',
                    'Digital Skills'     => 'Spreadsheet fluency, coding basics, and career-ready certifications.',
                ),
            ),
            'technology' => array(
                'label'        => 'Technology, Software & AI',
                'sub_example'  => 'e.g. Budget Android troubleshooting, or Practical AI automation for small teams',
                'palettes'     => array( 'indigo-tech', 'ocean-editorial', 'teal-modern' ),
                'font'         => 'modern-sans',
                'taglines'     => array(
                    'Practical Software & Tech',
                    'Clear AI & App Guides',
                    'Honest Tech How-Tos',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'All software tutorials, troubleshooting steps, and product evaluations are shared for educational and informational purposes. Software interfaces, pricing plans, and security patches change frequently. Back up important files before altering system settings, and consult official vendor documentation when working on production systems.',
                'categories'   => array(
                    'How-To Guides'      => 'Step-by-step troubleshooting tutorials and practical tech walkthroughs.',
                    'AI & Automation'    => 'Real-world workflows, AI tools, and practical prompt techniques.',
                    'Software & Apps'    => 'App comparisons, productivity tools, and feature breakdowns.',
                    'Cybersecurity'      => 'Account protection, privacy settings, password hygiene, and scam awareness.',
                    'Smartphones'        => 'Android and iOS optimization tips, settings guides, and fixes.',
                    'Laptops & PC'       => 'Hardware maintenance, Windows/macOS tips, and buying guidance.',
                    'Cloud & Hosting'    => 'Web infrastructure, backups, domains, and performance optimization.',
                    'Tech Explainers'    => 'Plain-English explanations of emerging standards, protocols, and devices.',
                    'Product Reviews'    => 'Hands-on feature evaluations, pros, trade-offs, and who each tool fits.',
                    'Developer Tools'    => 'Workflow utilities, APIs, and coding environment tips.',
                    'Wi-Fi & Networking' => 'Router optimization, mesh coverage, and home network security.',
                    'Error Fixes'        => 'Practical solutions for common OS, browser, and driver issues.',
                    'Productivity Stack' => 'Note apps, cloud storage, and cross-device workflows.',
                    'Buying Guides'      => 'Value comparisons for monitors, routers, SSDs, and everyday gear.',
                ),
            ),
            'health' => array(
                'label'        => 'Health, Nutrition & Wellness',
                'sub_example'  => 'e.g. Desk-worker posture & sleep hygiene, or Everyday balanced meal prep',
                'palettes'     => array( 'emerald-trust', 'teal-modern' ),
                'font'         => 'editorial-serif',
                'taglines'     => array(
                    'Everyday Wellness & Nutrition',
                    'Balanced Healthy Living Guides',
                    'Simple Fitness & Sleep',
                ),
                'ymyl'         => 'high',
                'disclaimer'   => 'All health, nutrition, and fitness content published on this website is strictly for general informational and educational purposes. It is NOT medical advice and must never replace diagnosis, treatment, or guidance from a licensed physician, registered dietitian, or qualified healthcare professional. Seek immediate medical care for urgent symptoms and consult your doctor before changing diets, supplements, or exercise routines.',
                'categories'   => array(
                    'Nutrition'          => 'Balanced eating fundamentals, micronutrients, and meal planning insights.',
                    'Fitness & Mobility' => 'Accessible strength, walking, stretching, and home movement routines.',
                    'Sleep & Recovery'   => 'Evidence-backed habits for rest quality, circadian rhythm, and energy.',
                    'Mental Wellbeing'   => 'Stress management practices, focus habits, and mindfulness techniques.',
                    'Healthy Living'     => 'Daily routines, hydration, posture, and preventive lifestyle habits.',
                    'Healthy Recipes'    => 'Simple, nutrient-focused dishes for everyday cooking.',
                    'Wellness Research'  => 'Plain-language summaries of peer-reviewed health studies.',
                    'Preventive Care'    => 'Understanding routine screenings, seasonal care, and hygiene habits.',
                    'Posture & Desk Ergonomics' => 'Preventing neck, back, and wrist strain during long desk hours.',
                    'Hydration & Energy' => 'Natural hydration habits and steady daytime focus.',
                    'Home Workouts'      => 'No-equipment routines for beginners and busy schedules.',
                    'Habit Building'     => 'Sustainable lifestyle shifts that stick over months.',
                ),
            ),
            'finance' => array(
                'label'        => 'Personal Finance & Money',
                'sub_example'  => 'e.g. Zero-based budgeting for young families, or Debt payoff & emergency funds',
                'palettes'     => array( 'emerald-trust', 'ocean-editorial' ),
                'font'         => 'modern-sans',
                'taglines'     => array(
                    'Smart Everyday Money Guides',
                    'Clear Budgeting & Saving',
                    'Personal Finance Made Clear',
                ),
                'ymyl'         => 'high',
                'disclaimer'   => 'Content on this site is provided strictly for general financial education and informational reading. We are not licensed financial advisors, certified public accountants, tax attorneys, or registered investment brokers. Tax laws, interest rates, banking terms, and market conditions vary by region and personal circumstances — consult a qualified fiduciary or licensed financial professional before making investment, tax, or borrowing decisions.',
                'categories'   => array(
                    'Budgeting'           => 'Practical monthly budgeting systems and expense tracking methods.',
                    'Saving Money'        => 'Emergency funds, household savings strategies, and smart spending habits.',
                    'Banking & Cards'     => 'Understanding bank accounts, fees, transfers, and credit fundamentals.',
                    'Credit & Debt'       => 'Responsible debt payoff approaches and credit score literacy.',
                    'Investing Basics'    => 'Educational explainers on index funds, compounding, and risk concepts.',
                    'Tax Literacy'        => 'General overviews of deductions, record keeping, and filing readiness.',
                    'Retirement Planning' => 'Long-term savings concepts and pension planning fundamentals.',
                    'Financial Calculators'=> 'How to plan loans, savings goals, and household cash flow.',
                    'Family Finances'     => 'Shared household budgets, school planning, and insurance literacy.',
                    'Emergency Funds'     => 'Building liquid safety buffers step by step.',
                    'Side Income'         => 'Ethical ways to diversify household earnings and track freelance taxes.',
                    'Smart Spending'      => 'Avoiding hidden subscriptions, fees, and impulse purchases.',
                ),
            ),
            'business' => array(
                'label'        => 'Business, Marketing & Operations',
                'sub_example'  => 'e.g. Local service business SEO & operations, or Solo creator workflows',
                'palettes'     => array( 'indigo-tech', 'amber-warm', 'ocean-editorial' ),
                'font'         => 'modern-sans',
                'taglines'     => array(
                    'Practical Small Business Guides',
                    'Marketing & Team Playbooks',
                    'Independent Growth & Ops',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Business strategies, marketing examples, and revenue frameworks are shared for educational reference only. Business outcomes depend on execution, market demand, capital, and local regulations. Always verify legal, licensing, and accounting compliance with qualified local advisors before launching or restructuring a business.',
                'categories'   => array(
                    'Small Business'     => 'Day-to-day operations, pricing clarity, and customer service playbooks.',
                    'Digital Marketing'  => 'Organic search, email communication, and ethical audience growth.',
                    'Entrepreneurship'   => 'Validating ideas, early customer discovery, and business planning.',
                    'Productivity'       => 'Time management, SOP documentation, and lean team systems.',
                    'E-Commerce'         => 'Online store operations, checkout UX, and fulfillment workflows.',
                    'Freelancing'        => 'Client proposals, scoping projects, and independent work practices.',
                    'Leadership'         => 'Hiring principles, team communication, and operational alignment.',
                    'Case Studies'       => 'Lessons drawn from real operational wins and common mistakes.',
                    'Local SEO'          => 'Business profiles, reviews, and neighborhood discovery.',
                    'Customer Support'   => 'Ticket workflows, retention habits, and clear policies.',
                    'Remote Teams'       => 'Async communication, onboarding checklists, and documentation.',
                    'Sales & Proposals'  => 'Discovery calls, fair pricing models, and transparent scopes.',
                ),
            ),
            'travel' => array(
                'label'        => 'Travel Guides & Destinations',
                'sub_example'  => 'e.g. Budget rail itineraries in Asia, or Family-friendly weekend road trips',
                'palettes'     => array( 'teal-modern', 'ocean-editorial', 'amber-warm' ),
                'font'         => 'clean-humanist',
                'taglines'     => array(
                    'Practical Destination Guides',
                    'Smooth Travel & Itineraries',
                    'Smart Route & Trip Notes',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Travel schedules, visa rules, entry requirements, attraction hours, and accommodation pricing change regularly. Confirm official government travel advisories, carrier baggage rules, and booking cancellation terms directly with providers prior to departure.',
                'categories'   => array(
                    'Destination Guides' => 'Neighborhood overviews, seasonal timing, and curated local itineraries.',
                    'Travel Planning'    => 'Packing checklists, transit logistics, and itinerary budgeting.',
                    'Budget Travel'      => 'Smart ways to reduce transit and accommodation costs without cutting comfort.',
                    'Food & Culture'     => 'Local etiquette, regional dishes, and cultural highlights.',
                    'Accommodation'      => 'Choosing safe, well-located stays for solo, family, and remote work trips.',
                    'Safety & Visas'     => 'Document prep, travel insurance literacy, and transit awareness.',
                    'Weekend Trips'      => 'Short, practical getaways designed around 2-to-3-day schedules.',
                    'Family Travel'      => 'Kid-friendly pacing, transit comfort, and lodging tips.',
                    'Rail & Road Trips'  => 'Scenic train routes, car rentals, and driving preparation.',
                    'Solo Travel'        => 'Neighborhood selection, safety habits, and solo budgeting.',
                    'Packing & Gear'     => 'Carry-on essentials, adapters, and durable luggage tips.',
                    'Seasonal Travel'    => 'Shoulder-season timing and crowd-free destination picks.',
                ),
            ),
            'lifestyle' => array(
                'label'        => 'Lifestyle, Home & Everyday Living',
                'sub_example'  => 'e.g. Small-apartment organization, or Intentional minimalist routines',
                'palettes'     => array( 'burgundy-classic', 'teal-modern', 'amber-warm' ),
                'font'         => 'clean-humanist',
                'taglines'     => array(
                    'Calm Homes & Routines',
                    'Practical Everyday Living',
                    'Simple Home & Habits',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Lifestyle, home improvement, and personal organization articles reflect general practical ideas and personal experience. For electrical, plumbing, structural, or safety-related home projects, follow local building codes and hire certified professionals.',
                'categories'   => array(
                    'Home Organization'  => 'Decluttering methods, small-space storage, and maintenance schedules.',
                    'Daily Routines'     => 'Habit design, morning structures, and practical work-life balance.',
                    'Personal Growth'    => 'Reading habits, goal setting, and lifelong learning ideas.',
                    'Family & Home'      => 'Practical household planning, shared routines, and weekend activities.',
                    'Home Care & DIY'    => 'Seasonal cleaning checklists and simple home upkeep.',
                    'Mindful Living'     => 'Digital boundaries, intentional purchasing, and slower weekends.',
                    'Small Spaces'       => 'Smart apartment layouts, vertical storage, and calm interiors.',
                    'Time Management'    => 'Weekly resets, distraction blockers, and realistic scheduling.',
                    'Gift & Hosting'     => 'Thoughtful hosting ideas, seasonal checklists, and practical gifts.',
                    'Hobbies & Crafts'   => 'Screen-free creative projects, journaling, and reading lists.',
                    'Wardrobe Basics'    => 'Capsule closets, fabric care, and seasonal rotation.',
                    'Eco Living'         => 'Reducing waste, energy-saving home habits, and durable goods.',
                ),
            ),
            'gardening' => array(
                'label'        => 'Gardening & Outdoor Living',
                'sub_example'  => 'e.g. Balcony container vegetables, or Low-water perennial landscaping',
                'palettes'     => array( 'emerald-trust', 'amber-warm' ),
                'font'         => 'editorial-serif',
                'taglines'     => array(
                    'Home Garden & Plant Care',
                    'Soil, Herbs & Kitchen Yards',
                    'Practical Growing Guides',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Planting windows, soil amendments, and pest-control practices depend on your hardiness zone and microclimate. Verify plant toxicity before introducing new species around children or pets, and always follow manufacturer safety directions on garden tools and inputs.',
                'categories'   => array(
                    'Vegetable Gardening'=> 'Raised beds, container tomatoes, herbs, and seasonal harvest calendars.',
                    'Houseplants'        => 'Light, watering schedules, repotting, and indoor plant diagnostics.',
                    'Soil & Composting'  => 'Building nutrient-rich compost, mulching, and soil testing.',
                    'Flowers & Perennials'=> 'Pollinator beds, pruning seasons, and long-blooming borders.',
                    'Pest & Disease Care'=> 'Identifying common leaf issues and gentle, integrated solutions.',
                    'Garden Tools'       => 'Choosing, sharpening, and maintaining essential hand tools.',
                    'Landscaping'        => 'Practical yard layouts, pathways, and low-water outdoor design.',
                    'Container & Balcony'=> 'Growing herbs, greens, and berries in small pots and balconies.',
                    'Herbs & Spices'     => 'Basil, mint, rosemary, coriander, and kitchen windowsill care.',
                    'Seasonal Planting'  => 'Spring, monsoon, autumn, and winter sowing calendars.',
                    'Lawn & Trees'       => 'Mowing heights, watering depth, and young tree pruning.',
                    'Watering & Drip'    => 'Efficient drip irrigation, rain barrels, and drought resilience.',
                ),
            ),
            'news' => array(
                'label'        => 'Explainers, Trends & Current Affairs',
                'sub_example'  => 'e.g. Policy & digital economy explainers, or Local civic & public-service updates',
                'palettes'     => array( 'burgundy-classic', 'ocean-editorial' ),
                'font'         => 'editorial-serif',
                'taglines'     => array(
                    'Clear Topic Explainers',
                    'Policy & Trend Briefings',
                    'Fact-Checked Daily Context',
                ),
                'ymyl'         => 'high',
                'disclaimer'   => 'Our explainers and news summaries aim to verify facts against primary public announcements and reputable sources at publication time. Developing stories evolve quickly — check timestamps, official releases, and our corrections policy if you notice updated information.',
                'categories'   => array(
                    'Explainers'         => 'Background context answering how and why major topics matter.',
                    'Economy & Markets'  => 'Consumer impact, inflation context, and workplace trends.',
                    'Policy & Public'    => 'Plain-language breakdowns of regulations and public notices.',
                    'Science & Tech'     => 'Notable research findings and digital policy developments.',
                    'Global Trends'      => 'Cross-border developments with practical everyday context.',
                    'Fact Checks'        => 'Clarifying viral claims using primary source documentation.',
                    'Education & Youth'  => 'Public exam policies, university reforms, and skill shifts.',
                    'Energy & Climate'   => 'Solar adoption, grid policy, and weather preparedness.',
                    'Consumer Alerts'    => 'Price updates, digital scams, and citizen service portals.',
                    'Local Briefings'    => 'Municipal updates, transit projects, and community notices.',
                ),
            ),
            'food' => array(
                'label'        => 'Food, Cooking & Kitchen Guides',
                'sub_example'  => 'e.g. 30-minute weeknight pantry meals, or Home baking fundamentals',
                'palettes'     => array( 'amber-warm', 'burgundy-classic' ),
                'font'         => 'editorial-serif',
                'taglines'     => array(
                    'Tested Everyday Home Recipes',
                    'Simple Meals & Kitchen Tips',
                    'Cooking Guides & Prep',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Recipe nutrition estimates, allergen swaps, and cooking times vary based on exact ingredient brands and oven calibrations. Always verify ingredient labels for food allergies, and use calibrated food thermometers to ensure safe internal cooking temperatures.',
                'categories'   => array(
                    'Weeknight Meals'     => 'Fast, balanced dinners using accessible pantry ingredients.',
                    'Healthy Salads'      => 'Crisp bowls, dressings, and protein-packed lunch recipes.',
                    'Baking & Bread'      => 'Measured ratios, yeast tips, and reliable oven techniques.',
                    'Meal Prep'           => 'Batch cooking, safe refrigeration, and freezer-friendly dishes.',
                    'Breakfast & Brunch'  => 'Energizing morning staples, oats, eggs, and weekend bakes.',
                    'Vegetarian Cooking'  => 'Flavorful plant-forward meals, lentils, and roasted veggies.',
                    'Soups & Stews'       => 'Comforting one-pot broths, curries, and slow-simmered dishes.',
                    'Air Fryer & Quick'   => 'Crispy, low-oil recipes for busy weeknights.',
                    'Spices & Pantry'     => 'Ingredient substitutions, spice blends, and smart pantry organization.',
                    'Budget Family Meals' => 'Low-cost, crowd-pleasing meals using everyday staples.',
                    'Snacks & Appetizers' => 'Homemade dips, finger foods, and lighter afternoon bites.',
                    'Drinks & Smoothies'  => 'Brewing guides, homemade infusions, teas, and smoothies.',
                    'Kitchen Tools'       => 'Honest guidance on pans, knives, thermometers, and appliances.',
                    'Cooking Basics'      => 'Knife skills, pan care, seasoning, and temperature safety.',
                ),
            ),
            'automotive' => array(
                'label'        => 'Automotive, EVs & Car Maintenance',
                'sub_example'  => 'e.g. Used-car inspection checklists, or Hybrid & EV ownership basics',
                'palettes'     => array( 'indigo-tech', 'amber-warm', 'ocean-editorial' ),
                'font'         => 'modern-sans',
                'taglines'     => array(
                    'Smart Car Ownership Guides',
                    'Clear Maintenance & EV Notes',
                    'Driver Checklists & Care',
                ),
                'ymyl'         => 'high',
                'disclaimer'   => 'Automotive maintenance tips, dashboard diagnostics, and buying checklists are for general educational awareness only. Vehicle systems vary by make, model year, and trim — consult your official owner\'s manual and have safety-critical repairs inspected by a certified mechanic.',
                'categories'   => array(
                    'Maintenance Basics' => 'Fluid checks, tire care, battery health, and seasonal prep.',
                    'Buying Guides'      => 'Used-car inspection lists, trim comparisons, and ownership costs.',
                    'EVs & Hybrids'      => 'Home charging, range realities, and battery maintenance explainers.',
                    'Troubleshooting'    => 'Understanding common warning lights, noises, and OBD-II codes.',
                    'Road Safety'        => 'Braking, visibility, child-seat basics, and emergency kits.',
                    'Auto Gear'          => 'Dashcams, inflators, and practical trunk essentials.',
                    'Fuel Efficiency'    => 'Driving habits, tire pressure, and maintenance that save fuel.',
                    'Tires & Brakes'     => 'Tread depth, rotation schedules, and brake pad wear signs.',
                    'Car Care & Wash'    => 'Interior protection, headlight restoration, and paint care.',
                    'Motorcycles & Scooters'=> 'Two-wheeler upkeep, chain care, and commuter safety.',
                ),
            ),
            'real-estate' => array(
                'label'        => 'Real Estate, Housing & Renting',
                'sub_example'  => 'e.g. First-time homebuyer inspection guides, or Tenant rights & lease checklists',
                'palettes'     => array( 'ocean-editorial', 'emerald-trust', 'amber-warm' ),
                'font'         => 'editorial-serif',
                'taglines'     => array(
                    'Clear Home Buying Guides',
                    'Renting & Property Literacy',
                    'Practical Housing Checklists',
                ),
                'ymyl'         => 'high',
                'disclaimer'   => 'Real estate articles provide general educational background and do not constitute legal, mortgage, appraisal, or brokerage advice. Property contracts, zoning rules, and tenant laws differ significantly by city and state — consult a licensed real estate attorney, inspector, or mortgage advisor before signing binding documents.',
                'categories'   => array(
                    'Buying Guides'      => 'Pre-approval prep, inspection red flags, and closing checklists.',
                    'Renting & Leases'   => 'Lease clauses, security deposits, and move-in documentation.',
                    'Home Inspections'   => 'Spotting roof, foundation, plumbing, and moisture risks early.',
                    'Property Upkeep'    => 'Protecting home value with preventive seasonal maintenance.',
                    'Neighborhoods'      => 'Evaluating commute, utilities, schools, and local amenities.',
                    'Mortgages & Costs'  => 'Understanding escrow, closing fees, insurance, and ownership budgets.',
                    'First-Time Buyers'  => 'Down-payment planning, budgeting, and offer steps.',
                    'Renovation ROI'     => 'Practical kitchen, bath, and insulation upgrades that add value.',
                    'Legal & Titles'     => 'Property tax records, deeds, and contract review questions.',
                    'Commercial & Plots' => 'Zoning basics, utilities access, and site due diligence.',
                ),
            ),
            'gaming' => array(
                'label'        => 'Gaming, Apps & Setup Guides',
                'sub_example'  => 'e.g. PC frame-rate optimization & cozy indie reviews, or Mobile controller guides',
                'palettes'     => array( 'indigo-tech', 'teal-modern', 'burgundy-classic' ),
                'font'         => 'modern-sans',
                'taglines'     => array(
                    'Settings, Reviews & Gear',
                    'Smooth FPS & Walkthroughs',
                    'Practical PC & Console Notes',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Performance benchmarks, settings recommendations, and patch notes reflect testing conditions at the time of publication. Game updates, hardware drivers, and digital store pricing change frequently. Download software only from official publisher storefronts.',
                'categories'   => array(
                    'Optimization Guides'=> 'Graphics settings, FPS stability, and latency troubleshooting.',
                    'Game Reviews'       => 'Balanced impressions covering gameplay loops, value, and performance.',
                    'Walkthroughs'       => 'Spoiler-aware progression guides, builds, and mechanics tips.',
                    'Gaming Hardware'    => 'Controllers, monitors, headsets, and desk ergonomics.',
                    'Indie & Co-op'      => 'Hidden gems, solo stories, and multiplayer recommendations.',
                    'Mobile Gaming'      => 'Storage management, controller support, and battery-friendly settings.',
                    'PC Builds & GPUs'   => 'Budget GPU pairings, cooling airflow, and SSD upgrades.',
                    'Console Tips'       => 'Storage expansion, display HDR calibration, and subscription guides.',
                    'Retro & Classics'   => 'Timeless strategy, RPG, and platformer recommendations.',
                    'Streaming & Setup'  => 'Mic clarity, lighting basics, and capture settings.',
                ),
            ),
            'custom' => array(
                'label'        => 'Custom Niche (Define Your Own)',
                'sub_example'  => 'e.g. Solar battery backup for homes, or Photography lighting for beginners',
                'palettes'     => array( 'ocean-editorial', 'emerald-trust', 'indigo-tech', 'teal-modern' ),
                'font'         => 'modern-sans',
                'taglines'     => array(
                    'Practical Guides & Insights',
                    'Clear Independent Tutorials',
                    'Helpful Everyday Explainers',
                ),
                'ymyl'         => 'standard',
                'disclaimer'   => 'Information published on this website is intended for general educational and informational purposes. While our editorial team aims to present accurate, up-to-date explanations, details and official guidelines evolve over time — always verify critical decisions with primary sources or qualified specialists.',
                'categories'   => array(
                    'Guides'             => 'In-depth step-by-step guides covering foundational concepts.',
                    'How-To Tutorials'   => 'Actionable walkthroughs solving everyday reader problems.',
                    'Buying & Comparisons'=> 'Practical breakdowns comparing features, options, and trade-offs.',
                    'Tips & Best Practices'=> 'Curated advice and common pitfalls to avoid.',
                    'Resources & FAQs'   => 'Clear answers to frequent questions and reference checklists.',
                    'Beginner Basics'    => 'Getting started with essential terms, tools, and first steps.',
                    'Troubleshooting'    => 'Diagnosing common errors and practical fixes.',
                    'Checklists'         => 'Printable and step-by-step preparation lists.',
                    'Deep Dives'         => 'Detailed analyses and data-backed topic breakdowns.',
                    'News & Updates'     => 'Notable changes, standards updates, and new releases.',
                ),
            ),
        );
    }

    /**
     * Compact metadata exported to wizard JS for dynamic UI updates.
     *
     * @return array
     */
    public static function get_js_metadata() {
        $out = array();
        foreach ( self::get_niches() as $key => $n ) {
            $out[ $key ] = array(
                'label'       => $n['label'],
                'sub_example' => $n['sub_example'],
                'taglines'    => $n['taglines'],
                'categories'  => $n['categories'],
                'palettes'    => $n['palettes'],
                'font'        => $n['font'],
                'ymyl'        => $n['ymyl'],
            );
        }
        return $out;
    }

    /**
     * Build rich offline page pack using 3 distinct structural variants + user sub-angle/persona.
     *
     * @param array $ctx Context values from Setup Wizard.
     * @return array Keyed page definitions (title, slug, content).
     */
    public static function build_offline_pages( $ctx ) {
        $niches     = self::get_niches();
        $niche_key  = isset( $niches[ $ctx['niche'] ] ) ? $ctx['niche'] : 'custom';
        $cfg        = $niches[ $niche_key ];

        $site       = $ctx['site_name'] ? $ctx['site_name'] : get_bloginfo( 'name' );
        $domain     = $ctx['domain'] ? $ctx['domain'] : wp_parse_url( home_url(), PHP_URL_HOST );
        $home       = trailingslashit( home_url( '/' ) );
        $email      = $ctx['email'] ? $ctx['email'] : ( get_option( 'ap_public_contact_email', '' ) ?: get_option( 'admin_email' ) );
        $niche_name = ( 'custom' === $niche_key && ! empty( $ctx['custom_niche'] ) ) ? $ctx['custom_niche'] : $cfg['label'];
        $sub_angle  = ! empty( $ctx['sub_angle'] ) ? $ctx['sub_angle'] : $niche_name;
        $audience   = ! empty( $ctx['audience'] ) ? $ctx['audience'] : 'readers looking for clear, practical answers';
        $country    = ! empty( $ctx['country'] ) ? $ctx['country'] : 'international readers';
        $author     = ! empty( $ctx['author_name'] ) ? $ctx['author_name'] : 'Editorial Team';
        $role       = ! empty( $ctx['author_role'] ) ? $ctx['author_role'] : 'Managing Editor';
        $catalog = UASK_Languages::category_catalog( $niche_key, $ctx['language'] ?? 'en', $ctx['custom_niche'] ?? '' );
        $cats = ! empty( $ctx['selected_cats'] ) ? $ctx['selected_cats'] : array_keys( array_slice( $catalog, 0, 5, true ) );
        foreach ( $cats as $label ) {
            if ( ! isset( $catalog[ $label ] ) ) {
                $catalog[ $label ] = UASK_Languages::format_localized_category_desc( $ctx['language'] ?? 'en', $label );
            }
        }
        $variant    = abs( (int) ( $ctx['copy_variant'] ?? 0 ) ) % 3;
        $today      = date_i18n( get_option( 'date_format' ) );
        $use_cf7    = ! empty( $ctx['use_cf7'] );
        $cf7_code   = ! empty( $ctx['cf7_shortcode'] ) ? $ctx['cf7_shortcode'] : '[uask_contact_form]';
        $location   = trim( sanitize_text_field( (string) ( $ctx['entity_location'] ?? ( $ctx['publisher_location'] ?? '' ) ) ) );
        $affiliate  = ! empty( $ctx['affiliate_disclosure'] );

        $cat_bullets = '<ul>';
        foreach ( $cats as $c ) {
            $desc = $cfg['categories'][ $c ] ?? ( 'Practical guides, explainers, and updates around ' . $c . '.' );
            $cat_bullets .= '<li><strong>' . esc_html( $c ) . ':</strong> ' . esc_html( $desc ) . '</li>';
        }
        $cat_bullets .= '</ul>';

        $e_site   = esc_html( $site );
        $e_domain = esc_html( $domain );
        $e_home   = esc_url( $home );
        $e_mail   = esc_attr( $email );
        $e_niche  = esc_html( $niche_name );
        $e_angle  = esc_html( $sub_angle );
        $e_aud    = esc_html( $audience );
        $e_region = esc_html( $country );
        $e_author = esc_html( $author );
        $e_role   = esc_html( $role );

        // 3 distinct structural variants for About Us.
        $trust_facts = ( isset( $ctx['trust_facts'] ) && is_array( $ctx['trust_facts'] ) )
            ? ( class_exists( 'UASK_Trust_Pages' ) ? UASK_Trust_Pages::sanitize_facts( $ctx['trust_facts'] ) : $ctx['trust_facts'] )
            : ( class_exists( 'UASK_Trust_Pages' ) ? UASK_Trust_Pages::get_facts() : array() );
        if ( ! empty( $affiliate ) ) {
            $trust_facts['has_affiliate'] = 1;
        }
        $trust_blocks = class_exists( 'UASK_Trust_Pages' )
            ? UASK_Trust_Pages::conditional_blocks( $niche_key, $trust_facts )
            : array( 'disclaimer_extra' => '', 'privacy_extra' => '', 'editorial_extra' => '' );
        $trust_missing = class_exists( 'UASK_Trust_Pages' ) ? UASK_Trust_Pages::missing_items( $trust_facts, $niche_key ) : array();
        $mission_line = ! empty( $trust_facts['mission'] ) ? '<p>' . esc_html( (string) $trust_facts['mission'] ) . '</p>' : '';
        $reply_line   = ! empty( $trust_facts['reply_window'] ) ? ' ' . esc_html( 'Estimated reply window: ' . (string) $trust_facts['reply_window'] . '.' ) : '';

        $about_variants = array(
            0 => '<p>Welcome to <strong>' . $e_site . '</strong> (<a href="' . $e_home . '">' . $e_domain . '</a>), an independent publication dedicated to <strong>' . $e_angle . '</strong> within the broader ' . $e_niche . ' space. We build practical, plain-language resources tailored for ' . $e_aud . ' across ' . $e_region . '.</p>'
                . '<h2>Why We Started ' . $e_site . '</h2>'
                . ( '' !== $mission_line ? $mission_line : '<p>Finding clear, well-structured information online often means sorting through scattered forum threads or padded articles. ' . $e_site . ' organizes practical answers into readable guides with clear headings and verifiable references.</p>' )
                . '<h2>Topics Covered on This Site</h2>' . $cat_bullets
                . '<h2>Editorial Stewardship &amp; Reader Trust</h2>'
                . '<p>Content on ' . $e_site . ' is overseen by <strong>' . $e_author . '</strong> (' . $e_role . '). Guides aim to answer the main question clearly, note practical limitations, and link to primary sources where official rules or specs apply.</p>'
                . '<h2>Independence &amp; Corrections</h2>'
                . '<p>' . $e_site . ' operates independently and is not endorsed by outside brands or institutions unless explicitly stated. Spot an outdated figure or broken reference? Write to us anytime at <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>.</p>',

            1 => '<p><strong>' . $e_site . '</strong> publishes reader-first explainers and actionable guides centered on <strong>' . $e_angle . '</strong>. Whether you are researching fundamentals or comparing practical options, our goal is to save you time with clear, well-organized writing.</p>'
                . '<h2>Who We Serve</h2>'
                . '<p>Our articles are written primarily for ' . $e_aud . ' in ' . $e_region . '. Instead of burying simple answers under jargon, we break complex subjects into logical checklists, comparisons, and step-by-step walkthroughs.</p>'
                . '<h2>Core Sections</h2>' . $cat_bullets
                . '<h2>How Guides Are Reviewed</h2>'
                . '<p>Led by ' . $e_author . ' (' . $e_role . '), our editorial workflow checks official documentation, current standards, and practical usability before publishing, and revisits key guides whenever major updates occur.</p>'
                . '<h2>Reach the Team</h2>'
                . '<p>Reader feedback shapes what we cover next. Send questions, topic suggestions, or corrections directly to <a href="mailto:' . $e_mail . '">' . $e_mail . '</a> or visit our Contact page.</p>',

            2 => '<p>At <strong>' . $e_site . '</strong>, we focus on clarity over noise. Covering ' . $e_niche . '—with special emphasis on <strong>' . $e_angle . '</strong>—our publication turns complicated topics into structured guides that ' . $e_aud . ' can act on right away.</p>'
                . '<h2>What Makes Our Approach Practical</h2>'
                . '<ul><li><strong>Actionable Structure:</strong> Scannable sections, clear takeaways, and zero filler.</li><li><strong>Transparent Sources:</strong> Key claims and requirements reference official announcements or primary documentation.</li><li><strong>Ongoing Updates:</strong> Articles display publication and revision dates so readers know how current a guide is.</li></ul>'
                . '<h2>Main Content Areas</h2>' . $cat_bullets
                . '<h2>Meet the Editor</h2>'
                . '<p>' . $e_site . ' is managed by <strong>' . $e_author . '</strong>, ' . $e_role . '. For editorial questions, media inquiries, or correction notices, email <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>.</p>',
        );

        // 3 distinct Editorial Policy variants.
        $editorial_variants = array(
            0 => '<p><strong>Last reviewed:</strong> ' . esc_html( $today ) . '</p>'
                . '<p>Trust is earned through accuracy and transparency. This Editorial Policy outlines how ' . $e_site . ' plans, researches, reviews, and updates content on <strong>' . $e_angle . '</strong>.</p>'
                . '<h2>1. Source Verification</h2><p>Whenever we cite rules, technical specifications, dates, or statistics, we cross-check primary documentation, official portals, or recognized standards rather than repeating unverified rumors.</p>'
                . '<h2>2. Reader-First Structure</h2><p>Articles are written for real people (' . $e_aud . ')—never stuffed with repetitive phrasing. Each guide uses clear headings, logical steps, and honest limitations.</p>'
                . '<h2>3. Updates &amp; Corrections</h2><p>If policies, software versions, or prices change, we update affected articles and display the updated date. Readers can report factual errors to <a href="mailto:' . $e_mail . '">' . $e_mail . '</a> for prompt review.</p>'
                . '<h2>4. Advertising &amp; Editorial Independence</h2><p>Display advertising or affiliate partnerships, where present, never dictate our editorial conclusions or factual reporting.</p>',

            1 => '<p><strong>Updated:</strong> ' . esc_html( $today ) . '</p>'
                . '<p>' . $e_site . ', overseen by ' . $e_author . ' (' . $e_role . '), follows strict editorial principles to keep ' . $e_niche . ' guides dependable and easy to verify.</p>'
                . '<h2>Accuracy &amp; Source Checks</h2><p>Guides aim to match linked primary documentation and practical clarity. High-impact topics include explicit informational disclaimers so readers know when to consult official authorities or licensed professionals.</p>'
                . $trust_blocks['editorial_extra']
                . '<h2>Originality Standard</h2><p>We do not republish scraped material or unverified syndications. Content is researched, structured, and reviewed before going live on ' . $e_domain . '.</p>'
                . '<h2>Feedback &amp; Corrections</h2><p>If something looks unclear or out of date, contact <a href="mailto:' . $e_mail . '">' . $e_mail . '</a> with the article URL and details.</p>',

            2 => '<p>At ' . $e_site . ', editorial integrity guides every article we publish across ' . $e_angle . '.</p>'
                . '<h2>Research Principles</h2><ul><li>Prioritize primary documentation and official notices.</li><li>State assumptions, regional scope (' . $e_region . '), and date context clearly.</li><li>Distinguish general educational context from licensed professional advice.</li></ul>'
                . '<h2>Corrections Policy</h2><p>We welcome reader corrections. Substantive fixes are documented by updating the article body and revision timestamp. Reach the editorial desk at <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>.</p>'
                . '<h2>Commercial Separation</h2><p>Advertisements displayed on ' . $e_domain . ' are clearly separated from editorial text and do not influence topic selection or recommendations.</p>',
        );

        $contact_form_block = $use_cf7 ? $cf7_code : '[uask_contact_form]';
        $loc_line_contact   = '' !== $location ? '<strong>Operating City / Region:</strong> ' . esc_html( $location ) . '<br>' : '';
        $contact_html = '<p>Thank you for visiting <strong>' . $e_site . '</strong>. We welcome reader questions, factual corrections, partnership inquiries, and privacy requests regarding our content on ' . $e_angle . '.</p>'
            . '<h2>Direct Contact Details</h2>'
            . '<p><strong>Editorial &amp; General Inquiries:</strong> <a href="mailto:' . $e_mail . '">' . $e_mail . '</a><br>'
            . '<strong>Website:</strong> <a href="' . $e_home . '">' . $e_domain . '</a><br>'
            . $loc_line_contact
            . '<strong>Managed by:</strong> ' . $e_author . ' (' . $e_role . ')</p>'
            . '<h2>Send Us a Message</h2>'
            . '<p>Use the form below and include the relevant page link if you are reporting a correction or technical issue.' . $reply_line . '</p>'
            . $contact_form_block;

        $privacy_html = '<p><strong>Effective Date:</strong> ' . esc_html( $today ) . '</p>'
            . '<p>This Privacy Policy explains how <strong>' . $e_site . '</strong> (<a href="' . $e_home . '">' . $e_domain . '</a>), operated by ' . $e_author . ', collects, uses, and protects information when visitors access our website.</p>'
            . '<h2>1. Information You Voluntarily Provide</h2>'
            . '<p>When you submit our contact form or email <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>, we collect the name, email address, subject, and message contents you provide solely to respond to and archive your inquiry.</p>'
            . '<h2>2. Automated Technical &amp; Server Logs</h2>'
            . '<p>Like most websites, our hosting infrastructure and security software may automatically log technical data such as IP address, browser type, operating system, referring URL, requested pages, and timestamps to prevent abuse, diagnose errors, and keep the website reliable.</p>'
            . '<h2>3. Cookies &amp; Similar Technologies</h2>'
            . '<p>Cookies are small files stored on your browser to remember preferences, measure site traffic, and support advertising where enabled. You can manage or clear cookies in your browser settings at any time. See our <a href="' . esc_url( home_url( '/cookie-policy/' ) ) . '">Cookie Policy</a> for details.</p>'
            . '<h2>4. Google AdSense &amp; Third-Party Advertising</h2>'
            . '<p>Where Google AdSense or third-party advertising partners are active on ' . $e_domain . ', Google, as a third-party vendor, uses cookies (including the DoubleClick DART cookie) and device identifiers to serve, cap, measure, and&mdash;subject to your consent choices&mdash;personalize advertisements based on your prior visits to this website or other websites on the internet.</p>'
            . '<ul><li>Learn how Google uses information from sites using its services and advertising technologies at <a href="https://policies.google.com/technologies/ads" target="_blank" rel="noopener noreferrer">Google Advertising Technologies</a>.</li>'
            . '<li>Manage personalized ad preferences through <a href="https://adssettings.google.com/" target="_blank" rel="noopener noreferrer">Google Ad Settings</a> or opt out of participating third-party ad networks via <a href="https://www.aboutads.info/choices/" target="_blank" rel="noopener noreferrer">AboutAds Choices</a>.</li></ul>'
            . '<h2>5. Analytics Services</h2>'
            . '<p>If website analytics tools are enabled, aggregated usage metrics (such as popular pages, device types, and session duration) help us improve our guides and site performance.</p>'
            . '<h2>6. Data Sharing, Retention &amp; Security</h2>'
            . '<p>We do not sell personal contact submissions. Information may be processed by essential hosting, email delivery, anti-spam, analytics, or advertising service providers, or disclosed when legally required. We keep inquiry records only as long as reasonably needed for support and legal compliance.</p>'
            . '<h2>7. Your Privacy Rights (GDPR / UK GDPR / CCPA &amp; Regional Laws)</h2>'
            . '<p>Depending on your jurisdiction, you may have the right to request access to, correction of, restriction of, or deletion of personal data we hold, or to withdraw consent for non-essential cookies via our consent mechanism. Contact <a href="mailto:' . $e_mail . '">' . $e_mail . '</a> to exercise these rights.</p>'
            . '<h2>8. Children\'s Information</h2>'
            . '<p>' . $e_site . ' is designed for general informational reading and does not knowingly collect personal data from children under the age requiring parental consent. Contact us immediately if you believe a child submitted personal details so we can remove them.</p>'
            . '<h2>9. External Links &amp; Policy Updates</h2>'
            . '<p>Our articles link to external reference sites whose privacy practices we do not control. We may revise this Privacy Policy when website services or regulations change, updating the effective date above.</p>'
            . $trust_blocks['privacy_extra'];

        $terms_html = '<p><strong>Effective Date:</strong> ' . esc_html( $today ) . '</p>'
            . '<p>By accessing or using <strong>' . $e_site . '</strong> (<a href="' . $e_home . '">' . $e_domain . '</a>), you agree to these Terms and Conditions. If you disagree with any part, please discontinue use of the site.</p>'
            . '<h2>1. Informational Purpose Only</h2>'
            . '<p>Content published on ' . $e_site . ' focuses on ' . $e_niche . ' (' . $e_angle . ') for general educational reference. Nothing on this site constitutes personalized legal, medical, financial, or licensed professional advice.</p>'
            . '<h2>2. Acceptable Use</h2>'
            . '<p>You may read, bookmark, and share links to our articles for lawful personal or educational reference. You agree not to scrape content at scale, attempt unauthorized access, probe vulnerabilities, transmit spam, or interfere with server availability.</p>'
            . '<h2>3. Intellectual Property</h2>'
            . '<p>Original text, layout arrangements, custom graphics, and brand assets on ' . $e_domain . ' belong to ' . $e_site . ' or its contributors unless noted otherwise. Brief attributed quotations are permitted under fair use/dealing; republishing full articles without written permission is prohibited.</p>'
            . '<h2>4. Accuracy &amp; Availability</h2>'
            . '<p>We work hard to verify details at publication, but make no warranty that every page is error-free, uninterrupted, or current at all times. Verify critical facts directly with primary authorities.</p>'
            . '<h2>5. External Links &amp; Advertising</h2>'
            . '<p>Links to external websites and third-party advertisements (including Google AdSense where active) do not imply automatic endorsement. Any transactions with third-party sites are strictly between you and those providers.</p>'
            . '<h2>6. Limitation of Liability</h2>'
            . '<p>To the fullest extent allowed by applicable law, ' . $e_site . ' and its contributors are not liable for direct or indirect damages resulting from reliance on site information, temporary downtime, or external sites. Nothing herein limits liability that cannot lawfully be excluded.</p>'
            . '<h2>7. Changes &amp; Contact</h2>'
            . '<p>We may update these Terms periodically. Questions may be sent to <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>.</p>';

        $cookie_html = '<p><strong>Effective Date:</strong> ' . esc_html( $today ) . '</p>'
            . '<p>This Cookie Policy explains how <strong>' . $e_site . '</strong> (<a href="' . $e_home . '">' . $e_domain . '</a>) uses cookies and browser storage technologies.</p>'
            . '<h2>What Are Cookies?</h2>'
            . '<p>Cookies are small text files saved on your device when you load a webpage. They allow sites to maintain basic security, remember consent choices, measure traffic, and support advertising.</p>'
            . '<h2>Categories of Cookies Used</h2>'
            . '<ul><li><strong>Strictly Necessary / Essential:</strong> Supports core WordPress functionality, form anti-spam tokens, security checks, and remembering whether you dismissed a cookie notice.</li>'
            . '<li><strong>Analytics (Where Enabled):</strong> Helps understand aggregated page views, popular topics, and load performance so we can improve guides.</li>'
            . '<li><strong>Advertising (Where Google AdSense Is Enabled):</strong> Google and certified ad partners may use cookies or local storage to deliver ads, limit repetitive impressions, prevent click fraud, and serve relevant ads according to your consent selection. Read <a href="https://policies.google.com/technologies/cookies" target="_blank" rel="noopener noreferrer">how Google uses cookies</a>.</li></ul>'
            . '<h2>Managing Your Cookie Preferences</h2>'
            . '<p>Visitors in regions governed by GDPR/ePrivacy or similar frameworks are presented with consent choices before non-essential advertising cookies operate. You can also block or delete cookies anytime via your browser privacy settings (Chrome, Firefox, Safari, Edge). Note that disabling essential cookies may affect contact form or site preferences.</p>'
            . '<h2>Contact</h2><p>For cookie or privacy questions, reach us at <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>.</p>';

        $disclaimer_html = '<p><strong>Effective Date:</strong> ' . esc_html( $today ) . '</p>'
            . '<p>The information published on <strong>' . $e_site . '</strong> (<a href="' . $e_home . '">' . $e_domain . '</a>) is provided in good faith for general informational and educational purposes regarding ' . $e_angle . '.</p>'
            . '<h2>Niche &amp; Subject-Matter Notice</h2>'
            . '<p>' . esc_html( $cfg['disclaimer'] ) . '</p>'
            . $trust_blocks['disclaimer_extra']
            . '<h2>External Links Disclaimer</h2>'
            . '<p>Articles may reference third-party resources for convenience or verification. We do not control the availability, accuracy, or privacy policies of external domains.</p>'
            . '<h2>Advertising &amp; Affiliate Disclosure</h2>'
            . '<p>' . $e_site . ' may display third-party advertisements (such as Google AdSense) or clearly labeled referral links to support hosting and editorial operations at no extra cost to readers. Advertising relationships never determine our editorial coverage.</p>'
            . ( $affiliate ? '<p><strong>FTC Material Connection Notice:</strong> In accordance with FTC 16 CFR Part 255 guidelines, whenever ' . $e_site . ' includes affiliate or partner referral links (marked with <code>rel="sponsored"</code>), purchases made through those links may earn our publication a modest commission at zero added cost to you.</p>' : '' )
            . '<h2>Contact</h2><p>If you require clarification on any notice above, contact <a href="mailto:' . $e_mail . '">' . $e_mail . '</a>.</p>';

        $about_html = $about_variants[ $variant ];
        if ( '' !== $location ) {
            $about_html .= '<p><strong>Operating Location:</strong> ' . esc_html( $location ) . '</p>';
        }

        $sitemap_html = '<p>Browse all essential pages, active topics, and published articles on <strong>' . $e_site . '</strong>.</p>[uask_sitemap]';

        $tagline_idx = $variant % count( $cfg['taglines'] );
        $lang        = sanitize_key( (string) ( $ctx['language'] ?? 'en' ) );

        if ( 'en' !== $lang && class_exists( 'UASK_Languages' ) ) {
            $words = UASK_Languages::get_strings_for( $lang );
            if ( isset( $words[ 'niche_' . $niche_key ] ) ) {
                $e_niche = esc_html( $words[ 'niche_' . $niche_key ] );
                if ( empty( $ctx['sub_angle'] ) ) { $e_angle = $e_niche; }
            }
            if ( 'Managing Editor' === $role ) { $e_role = esc_html( $words['editor'] ); }
            $loc = UASK_Languages::build_localized_offline_pack( $lang, array(
                'site'       => $e_site,
                'domain'     => $e_domain,
                'home'       => $e_home,
                'mail'       => $e_mail,
                'niche'      => $e_niche,
                'angle'      => $e_angle,
                'author'     => $e_author,
                'role'       => $e_role,
                'today'      => esc_html( $today ),
                'contact_sc' => $contact_form_block,
                'location'   => $location,
                'affiliate'  => $affiliate,
            ) );
            if ( is_array( $loc ) ) {
                $loc['categories'] = $catalog;
                return $loc;
            }
        }

        $aud_bio = ( false !== stripos( $audience, $sub_angle ) || false !== stripos( $audience, $niche_name ) )
            ? 'readers seeking clear, practical advice'
            : $audience;
        $hero_subtext = sprintf(
            'Explore step-by-step guides, comparisons, and verified explainers on %s at %s—written clearly for %s.',
            $sub_angle,
            $site,
            $country
        );

        return array(
            'tagline'      => $cfg['taglines'][ $tagline_idx ],
            'hero_eyebrow' => $niche_name,
            'hero_heading' => $site,
            'hero_subtext' => $hero_subtext,
            'author_bio'   => sprintf(
                '%s serves as %s at %s, researching and reviewing practical guides on %s for %s.',
                $author,
                $role,
                $site,
                $sub_angle,
                $aud_bio
            ),
            'categories'         => $catalog,
            'trust_review_items' => $trust_missing,
            'pages'        => array(
                'about-us' => array(
                    'title'   => 'About Us',
                    'content' => $about_html,
                ),
                'contact-us' => array(
                    'title'   => 'Contact Us',
                    'content' => $contact_html,
                ),
                'editorial-policy' => array(
                    'title'   => 'Editorial Policy',
                    'content' => $editorial_variants[ $variant ] . ( 1 !== $variant ? $trust_blocks['editorial_extra'] : '' ),
                ),
                'privacy-policy' => array(
                    'title'   => 'Privacy Policy',
                    'content' => $privacy_html,
                ),
                'terms-and-conditions' => array(
                    'title'   => 'Terms and Conditions',
                    'content' => $terms_html,
                ),
                'cookie-policy' => array(
                    'title'   => 'Cookie Policy',
                    'content' => $cookie_html,
                ),
                'disclaimer' => array(
                    'title'   => 'Disclaimer',
                    'content' => $disclaimer_html,
                ),
                'html-sitemap' => array(
                    'title'   => 'Sitemap',
                    'content' => $sitemap_html,
                ),
            ),
        );
    }

    /**
     * Build 1 niche-tailored Formatting Showcase Draft Post (Summary, H2/H3/H4 for Auto-TOC,
     * Table, Ordered & Bullet Lists, FAQs, Internal Links, and Action Ending).
     *
     * @param array $ctx Context values from Setup Wizard.
     * @return array
     */
    public static function build_showcase_draft_post( $ctx ) {
        $niches     = self::get_niches();
        $niche_key  = isset( $niches[ $ctx['niche'] ] ) ? $ctx['niche'] : 'technology';
        $cfg        = $niches[ $niche_key ];
        $site       = sanitize_text_field( (string) ( $ctx['site_name'] ?? get_bloginfo( 'name' ) ) );
        $niche_name = ( 'custom' === $niche_key && ! empty( $ctx['custom_niche'] ) ) ? $ctx['custom_niche'] : $cfg['label'];
        $sub_angle  = ! empty( $ctx['sub_angle'] ) ? $ctx['sub_angle'] : $niche_name;
        $cat_name   = ! empty( $ctx['primary_cat'] ) ? $ctx['primary_cat'] : key( $cfg['categories'] );
        $lang       = sanitize_key( (string) ( $ctx['language'] ?? 'en' ) );

        if ( 'en' !== $lang && class_exists( 'UASK_Languages' ) ) {
            return UASK_Languages::build_localized_showcase_post( $lang, array(
                'site'  => $site,
                'angle' => $sub_angle,
                'cat'   => $cat_name,
            ) );
        }

        $about_url  = esc_url( home_url( '/about-us/' ) );
        $ed_url     = esc_url( home_url( '/editorial-policy/' ) );
        $contact_url= esc_url( home_url( '/contact-us/' ) );

        $title = sprintf( '[Starter Template] Complete Guide to %s (%s)', $sub_angle, $cat_name );

        $html = '<p><em>[Editor Note: This is a formatting starter draft showing how headings, summaries, tables, lists, FAQs, and internal links look inside AdVantage Press. Replace this text with your original researched article before publishing.]</em></p>'
            . '<p>Readers searching for <strong>' . esc_html( $sub_angle ) . '</strong> want direct, actionable answers right away. In the first paragraph, state the core takeaway clearly before diving into step-by-step details.</p>'
            . '<blockquote><strong>Quick Summary:</strong> Use clear <code>H2/H3/H4</code> subheadings (never add a manual TOC or extra <code>H1</code>—the theme builds your Table of Contents automatically), include practical comparison tables, cite primary sources, and link internally to related guides on <a href="' . $about_url . '">' . esc_html( $site ) . '</a>.</blockquote>'
            . '<h2>1. Essential Overview of ' . esc_html( $sub_angle ) . '</h2>'
            . '<p>Break complex subjects into plain language. Explain who this guide helps, what prerequisites matter, and any common pitfalls readers should watch out for in ' . esc_html( $cat_name ) . '.</p>'
            . '<h3>Key Requirements &amp; Preparation</h3>'
            . '<ul><li><strong>Primary Prerequisite:</strong> Describe the first essential step or requirement clearly.</li>'
            . '<li><strong>Supporting Documentation / Tools:</strong> Mention official tools, specs, or reference checks.</li>'
            . '<li><strong>Verification Check:</strong> Remind readers how our <a href="' . $ed_url . '">editorial review standards</a> verify source dates and facts.</li></ul>'
            . '<h4>Sub-Detail Example (H4 Heading)</h4>'
            . '<p>Use <code>H4</code> headings sparingly for technical sub-steps, regional caveats, or specific troubleshooting cases under an <code>H3</code> section.</p>'
            . '<h2>2. Side-by-Side Comparison Table</h2>'
            . '<p>Tables help readers scan options quickly and boost engagement:</p>'
            . '<table><thead><tr><th>Option / Stage</th><th>Best For</th><th>Key Requirement</th><th>Estimated Time / Cost</th></tr></thead>'
            . '<tbody><tr><td>Starter Approach</td><td>Beginners in ' . esc_html( $cat_name ) . '</td><td>Basic checklist &amp; official verification</td><td>15–30 minutes</td></tr>'
            . '<tr><td>Intermediate Setup</td><td>Readers comparing alternatives</td><td>Detailed specs &amp; compatibility check</td><td>1–2 hours</td></tr>'
            . '<tr><td>Advanced Workflow</td><td>Long-term optimization</td><td>Ongoing tracking &amp; periodic updates</td><td>Ongoing</td></tr></tbody></table>'
            . '<h2>3. Step-by-Step Action Checklist</h2>'
            . '<ol><li><strong>Step 1 — Verify Official Requirements:</strong> Always start from authoritative documentation or primary portals.</li>'
            . '<li><strong>Step 2 — Prepare Your Inputs:</strong> Organize documents, settings, or baseline numbers before starting.</li>'
            . '<li><strong>Step 3 — Apply &amp; Test:</strong> Execute the main action carefully and check for edge-case errors.</li>'
            . '<li><strong>Step 4 — Review Related Guides:</strong> Link readers naturally to 3–5 deeper articles across ' . esc_html( $site ) . '.</li></ol>'
            . '<h2>4. Frequently Asked Questions</h2>'
            . '<h3>How often should details in ' . esc_html( $cat_name ) . ' be checked?</h3>'
            . '<p>Always confirm current rules, pricing, or eligibility dates directly on official websites before making decisions.</p>'
            . '<h3>Where can readers report updates or ask questions?</h3>'
            . '<p>Readers can reach our team anytime through the <a href="' . $contact_url . '">Contact Us page</a> so we can review corrections promptly.</p>'
            . '<h2>Next Steps Before You Proceed</h2>'
            . '<p>Wrap up with concrete next actions instead of generic filler. Remind readers what to verify first, link to your top related guide, and replace this template title and body with your original researched writing before clicking Publish.</p>';

        return array(
            'title'   => $title,
            'slug'    => 'starter-guide-template',
            'excerpt' => sprintf( 'A structured formatting draft demonstrating TOC, summary callout, comparison table, lists, H2-H4 hierarchy, FAQs, and internal links for %s.', $sub_angle ),
            'content' => $html,
        );
    }
}
