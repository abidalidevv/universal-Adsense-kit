# Abid Kit • Universal AdSense Kit ki poori discussion aur faislay

**23 December 2026 · Pakistan time · Product baseline v2.3.0**  
**Project** `C:\Users\Ali\Desktop\abc` · **Agla document** [roadmap.md](roadmap.md)

Yeh owner, editors aur aglay developer ke liye detailed meeting record hai. Sawal aur jawab maani ke saath Roman Urdu mein likhe hain. Repeated baatein ek hi jagah jama ki hain. Pehli 24 headings ka order rakha hai aur mazeed requests ko 25–35 mein organize kiya hai. Credentials, personal access details aur private configuration yahan copy nahi ki gayi.

> **Sab se important handover** — 6 log, 6 PCs. Har insaan apni assigned website ko shuru se akhir tak khud complete karta hai. Har site ki language, audience, design, categories, original evidence aur takmeel ki report alag honi hai. AdSense apply karne se pehle audit aur safe cleanup chahiye. Approval ke baad usi site par publishing jaari bhi reh sakti hai.

## Record kaise parhna hai

- **Maujooda** ka matlab v2.3.0 mein dekha gaya behavior hai. Purane report ke results jahan diye hain unko source ke saath alag rakha hai.
- **Faisla** owner ki latest preference hai. Baad ki correction pehle ke example ko replace karti hai.
- **Tajweez** implementation ka rasta hai. Iska matlab feature ship ho gaya ya owner ne har detail approve kar di, aisa nahi hai.
- **Future** ke items record mein rahenge. Inki wajah se current scope expand nahi karna.
- [Pehla handover](raw/CHATGPT-HANDOVER-BRIEF.md) v2.2.0 ki history hai. [v2.2.1 report](dist/UPDATE-REPORT-v2.2.1.md) aur [v2.3.0 report](dist/UPDATE-REPORT-v2.3.0.md) ke baad actual source ko priority deni hai.

## Guftagu ka silsila

| Marhala | Aapka sawal ya correction | Nateeja |
|---|---|---|
| Antigravity se handover | Kya project folder accessible hai, old ZIP safe rahegi aur plugin crash se kaise bachayenge? | Workspace mein project rakho. Versioned backups, isolated WordPress, release tests aur rollback har phase ka hissa hon. |
| Pehla audit | Har file, wizard, admin menus, theme, AI writer, rewriter, security, hosting aur cleanup samjho. | Existing features ki inventory banayi. Safeguards aur production runtime ki size limit preserve karni hai. |
| Sprint 1 | v2.2.1 se v2.3.0 mein sirf AI safety, facts, recovery aur duplicate drafts. | 6 fixes previous release report mein recorded hain. Is release mein design rewrite shamil nahi thi. |
| Deep dive | Approval se pehle kya add/remove kar sakte hain? Kya 400 checks, fixed targets, shortcuts ya separate plugin zaroori hain? | Policy, operational checks aur personal publishing strategy alag rakho. Har failed check actionable ho. |
| Pehli correction | Mere expert ki practical strategy continue rakho. Sirf issues nahi, unka fix bhi chahiye. Same IP, APIs, Flippa, CMP aur niche utilities explain karo. | Strict checklist, per-post evaluation, free-first approach, policy verification aur mukammal fix plan. |
| Doosri correction | 60 sawal har article par mat lagana. Domain manager skip karo. Editor ka naam manual. 30–42 articles, kam az kam 1,400 meaningful words. | Adaptive questions, useful hosting checks, English wizard, selected site language aur optional future handover. |
| Latest correction | Har worker poora project karta hai. Fonts, niche design, languages, domain watermark, charts aur deletion risks ko preserve karo. | Yeh record aur execution roadmap primary handover hain. Aakhri section mein latest request aur uska jawab hai. |

## Product ki baseline

### Setup Wizard ke 6 steps

| Step | Maujooda kaam | Agli direction |
|---|---|---|
| 1 · Site Brief | Domain, brand, author, niche, language, local audience, Autopilot | Domain ko hint samjho. Owner ka sector, sub-niche, audience, country, language aur editorial capability confirm karo. |
| 2 · Brand Logo Studio | Generated SVG ya custom logo | Site title, slogan aur icon ke alternatives. Long names, Arabic/Urdu glyphs, contrast aur small favicon preview. |
| 3 · Structural Look | Layout, header, footer, fonts, colors | Curated niche layouts. Desktop, mobile aur post preview. Manual choices lock kar sakte hon. |
| 4 · Content Pillars | Localized category pool, shuffle aur description | Intent-based taxonomy, article distribution, reusable tags, selected language aur manual edits ki protection. |
| 5 · Trust & Legal | Offline ya optional AI pages | Actual site facts se drafts. Editorial, contact aur privacy statements owner confirm kare. |
| 6 · Final Launch | SEO, ads, companion plugins, optional starter | Before/after summary, conflicts, draft-first starter aur verified save. Optional plugin sirf zaroorat par. |

### Admin ke 9 kaam

| Screen | Kya verify karna hai |
|---|---|
| Setup Wizard | Fresh setup, rerun, resume, preset import, theme install, child theme aur existing content safe rahe. |
| AdSense & CWV Readiness Audit | Technical, policy, content, mobile, manual evidence aur safe cleanup. |
| AdSense, CWV & SEO | Publisher ID, ads.txt, guarded ads, schema, OG, robots, sitemap, verification, analytics, image controls, redirects. |
| Contact Inbox | Form, spam handling, delivery, saved messages, forwarding aur recovery. CSS locked. |
| AI & Detector APIs | Provider, allowed model, quota, privacy, masked keys, diagnostic result, explicit fallback. |
| AI Article Writer | Brief, owner facts, sources, section generation, conclusion, review, resumable draft. |
| AI Scanner & Humanizer | Local editorial signals, optional remote scan, language-aware rewrite, protected facts aur diff. |
| Content Ops | Content map, related topics, consolidation, redirects, rollback, utility drafts, rejection evidence. |
| DeepScan Health | Batch crawling, queue progress, timeout, cron fallback, leases, incomplete cases aur retry. |

Setup tools Stage 1 mein remove hote hain. Stage 2 mein writer, audit aur editorial tools bhi remove ho jaate hain. Isliye stage badalne ke baad expected menus ka test alag karna hai.

### Sprint 1 mein jo pehle se bana hai

[v2.3.0 release report](dist/UPDATE-REPORT-v2.3.0.md) mein ye recorded results hain. Inhen future release tests ke liye baseline samjhein.

1. Rewriter mein protected numbers, currency, dates, links aur editor markers ka comparison. Regression example `<p>Cost 25 <a href="https://example.test/">Source</a></p>` se `<p>Cost 75</p>` reject hona chahiye.
2. Dummy owner facts `abc / def / ghi` reject, reusable simple lists aur Unicode facts supported.
3. 10,500-character cutoff ki jagah paginated review. Purane WordPress test mein 18,249 characters chaar prompts se reassemble hue. Failed part retry hota hai.
4. Session token, post ID, nonce, capabilities, save lease, same draft update aur browser recovery. New article aur resumed article alag rakho.
5. Editorial signals pehle. English conversation ka style hint Urdu, Arabic, Hindi ya formal writing par apply nahi hota. Detector se authorship prove nahi hoti.
6. Content Ops merge se pehle source status, meta aur redirect state ka record. Partial failure par rollback ya recoverable journal.

## 01 · Official rules aur owner ki strict strategy

**Aapka point.** Ek experienced publisher ki tested strategy se ache results aaye. Un practices ko retain karna hai chahe Google ne fixed numbers publish na kiye hon.

**Faisla.** Google policy, verified technical health, editorial quality aur owner strategy ke separate results honge. Published articles minimum 30, planning window 30–42. 43 ya zyada par penalty nahi. Eligible editorial article mein kam az kam 1,400 useful words. Heading, navigation, sidebar, related articles aur repeated boilerplate ko body count mein shamil na karein. Purpose-specific pages, calculators aur contact forms par word-padding nahi. Regional tokenization ko test karna hai.

| Item | Final treatment |
|---|---|
| 15 posts | Current advisory preserve rahegi. |
| 25 articles, 30-day domain, 1,000–1,500 words, 5 posts per category | Pehle diye gaye illustrative examples. Owner ke actual targets ko replace nahi karte. |
| 4–6 categories | Current wizard ki working range. Expert ne fixed count specify nahi kiya. Content plan ke mutabiq suggest karo. |
| Traffic aur clicks | Fixed traffic floor nahi. Reader ko article tak pohanchna aur useful answer milna chahiye. Ad clicks kabhi target ya manual test nahi. |
| 400 checks | Verified Google internal list claim na karo. Har local check ka evidence, scope aur fix ho. |
| 100% readiness | Saare applicable selected checks pass, mandatory manual approvals complete, fully scanned aur blockers zero. Google final review separate hai. |

**Misal.** 36 articles mein ek article 910 words ka hai. Wo useful ho sakta hai. Editorial score uski usefulness batayega. Owner ki length checklist usko pending rakhegi. Editor authentic comparison ya missed scenario add kar sakta hai. Filler generate nahi hoga.

## 02 · Audit ko practical kaise banayenge

Aapne poocha ke agar issues bata diye lekin unka fix nahi diya to readiness ka kya faida. Har finding mein URL, exact evidence, consequence, responsible screen, safe fix, preview, retest time aur rollback hon.

| ID | v2.3.0 ka gap ya risk | Proposed solution aur proof |
|---|---|---|
| A01 | 85% par strong score color aa sakta hai jab important check fail ho. | Score ke upar critical blocker ka final decision. 99% + broken homepage bhi Wait. |
| A02 | Readiness sample 200 published posts/pages tak. | Batches, stable IDs aur scanned/total. 201st item ka seeded fault pakro. |
| A03 | Appeal summary pehle 100 posts ko total keh sakti hai. | Actual total, scanned count, averages ka denominator aur exclusions dikhao. |
| A04 | 400 words ka thin heuristic har purpose ko describe nahi karta. | Intent, evidence aur task completion alag. Owner word target separate. |
| A05 | Pehle 10 users mein ek valid bio se site author check pass ho sakta hai. | Published byline se author, role, accessible bio aur truthful attribution verify. |
| A06 | 8 fixed trust slugs alternate ya translated pages miss karte hain. | Purpose → saved page ID → public URL → content. Slug fallback sirf discovery ke liye. |
| A07 | Contact shortcode ya email syntax delivery prove nahi karti. | Rendering, validation, test submission aur authorized receipt confirmation alag. |
| A08 | Local CMP flags se active status infer hota hai. | Configuration, loaded script, published message, regional observation separately report. |
| A09 | Appeal export publisher ID ya local file ko sufficient evidence samajh sakta hai. | Public ads.txt response, actual seller line aur host verify. |
| A10 | Sitemap function available hone se public XML prove nahi hoti. | Active SEO provider ka sitemap discover karo, parse karo aur article URLs sample karo. |
| A11 | Crawler list mein Google-Display-Ads-Bot missing. | Relevant bot probes, logs aur public fetch ka difference clearly show. |
| A12 | Internal link candidates latest 40 posts se. | Full published inventory, topic relevance aur old orphan articles bhi cover. |
| A13 | Sub-angle selected hai magar main article prompt mein fully use nahi hota. | Har chunk ko confirmed profile aur section brief mile. |
| A14 | Rewriter ko niche context limited milta hai. | Terminology, intended audience, purpose, locale aur protected evidence include. |
| A15 | Starter generation failure par fallback demo publish ho sakta hai. | Failure par publish stop, reason show, clearly labelled draft optional. |
| A16 | Slug match hone par unrelated published article update ho sakta hai. | ID aur creation ownership verify. Conflict par skip/new draft, preview. |
| A17 | Starter save result verify kiye baghair success report ho sakti hai. | WP_Error, zero ID, final status aur saved content validate karo. |
| A18 | Suggested names ko actual credentials samjha ja sakta hai. | Owner ka manual naam primary. Suggestion control retain, false identity auto-publish na ho. |
| A19 | Generic trust copy unverified review ya reply-time promise kar sakti hai. | Owner-confirmed data aur no invented commitments. |
| A20 | Provider free labels stale ho sakte hain. | Model-specific availability, account eligibility, billing mode, last test aur quota. |
| A21 | Cleanup snapshot purane contact aur SEO data preserve karta hai. | Recovery scope explain. Sale ke liye future sanitized copy, current snapshots private. |
| A22 | Site-level average weak post hide kar sakta hai. | Per-post result, stale checks, pending items aur exact fixes. |

**Decision example.** 36/36 articles analyzed, 35 reviewed, 1 unverified claim. Screen par 1 pending article aur exact sentence dikhe. Failed request ya unscanned URL ko green result na mile. Applicable N/A ke saath reason save ho. Article ya relevant setting edit par affected evidence stale ho jaye.

## 03 · AdSense API, same IP aur business model

Aapka concern tha ke 100 domains shared hosting par hain aur authorized API connection se ownership visible hogi. Hosting IP, operator login aur publisher account alag concepts hain. Account OAuth authorized hota hai. Shared IP ko akela rejection ka proof nahi maana. Account policy aur site quality apni jagah review honge.

AdSense Management API ke documented quotas aur read-only reporting discuss hue. API certain site states aur policy issues dikhati hai. Empty response ko all-clear na samjho. Earlier lookup mein default quotas 100 per minute per user/project, 500 per minute per project aur 10,000 daily the. Future integration se pehle dobara verify karna hai.

**Latest decision.** Account management owner ke paas. AdSense API abhi defer. Site Kit optional. Local exports se kaam chale. Policy discussion ka reference [one account per publisher](https://support.google.com/adsense/answer/9729), [site verification](https://support.google.com/adsense/answer/12169212), [API limits](https://developers.google.com/adsense/management/limits) aur [policy issues endpoint](https://developers.google.com/adsense/management/reference/rest/v2/accounts.policyIssues/list) hai.

## 04 · GoDaddy + Hostinger par sirf kaam ki cheezein

Aapne clarify kiya ke nameservers se website pehle hi connected hoti hai. Domain expiry dashboard, automatic DNS editing, registrar integration, email DNS suite aur general hosting manager current scope se bahar hain.

| Scope | Actual checks | Agar fail ho |
|---|---|---|
| Public URL | HTTPS, certificate, www/apex redirects, IPv4/IPv6 agar published ho, canonical, loops | Final host aur failed hop dikhao. AAAA absent par automatic fail nahi. |
| Availability | 403, 429, 5xx, blank response, cached maintenance, cold/warm load | URL, response time, repeated result aur firewall/cache/manual action. |
| WordPress | REST, loopback, scheduled test state, cron, PHP memory, timeouts, image library | Failed background job ko resumable batches. DISABLE_WP_CRON ho to external runner ka evidence. |
| Hostinger | LiteSpeed public cache, stale tags, PHP workers, CPU, RAM, disk, inodes | Jo hPanel se hi pata chale usko manual evidence ke taur par mark karo. |
| Recovery | Email receipt, backups, files aur DB consistency, restore test | Owner ko exact recovery path. Plugin snapshot ki limitations batao. |

Slow site ki investigation mein [Hostinger resource usage](https://www.hostinger.com/support/2436138-how-to-check-resource-usage-in-hostinger/), [cache](https://www.hostinger.com/support/6973388-how-to-clear-the-litespeed-cache-at-hostinger/) aur [backup restore](https://www.hostinger.com/support/3989447-how-to-restore-a-wordpress-website-from-backups-in-hostinger/) relevant hain. Koi live hPanel check is record mein claim nahi kiya gaya.

## 05 · Crawlers aur actual public access

Mediapartners-Google, Google-Display-Ads-Bot, regular visitor, mobile, Googlebot aur inspection tool ke liye relevant checks. Existing AdsBot probe ko correct context mein rakho. Homepage, representative posts, categories, legal pages, robots, public sitemap aur verification resources dekho. HTTP 200 ke saath body mein captcha, empty shell, login ya maintenance ho sakti hai. Logged-out public rendering aur cache differences dekho. Simulated user agent genuine Google visit ka proof nahi. Robots access, noindex aur ownership alag findings hain.

## 06 · Ownership

Selected verification method par expected ID, live HTML/meta/ads.txt, duplicate or previous IDs, Site Kit injection, cache aur theme-switch persistence check karo. Search Console DNS verification aur AdSense connection ko separate statuses do. Har available method simultaneously force nahi karna. [Google verification methods](https://support.google.com/adsense/answer/7584263).

## 07 · ads.txt

Root domain se actual text ya valid redirect, HTTP/HTTPS, correct seller ID, stale conflicting records, duplicated lines, physical versus virtual shadowing, subfolder WordPress aur Multisite owner boundaries. Unrelated seller lines preserve hon. A failed physical write ke baad public virtual response independently verify ho. Website ko shared web root edit karne ka implicit right nahi. [Google ads.txt guidance](https://support.google.com/adsense/answer/12171612) mein ye recommended hai. Selected ownership method mein zaroori file missing ho to us workflow ko pending rakho.

## 08 · Original Contribution Checker

**Aapka asal sawal.** WordPress Dashboard → Posts mein har article ke paas ek button ho. Click par bataye ke reader ko kya naya milta hai, kya missing hai aur low-value ka risk kahan hai. Har post ke end mein bhi ye facility ho.

**Aapki correction.** Har article ko ek hi 60-question form se judge karne se acha article bhi artificial ho sakta hai. Pehle article samjho. Relevant question ka answer evaluate karo. Irrelevant cheez missing dikhane se bacho.

**Interface ki tajweez.** Posts list mein Check Now, last review, quality, unknown facts aur next action. Editor ke end mein Check Contribution, Review Facts, Compare Existing Posts, Suggest Improvements aur Review Changes. Existing `UASK_Post_Quality_Metabox` ko extend karo. Gutenberg, Classic Editor, saved draft, unsaved changes aur revisions ka version clearly dikhao.

### Owner ke original 15 points ki mapping

| Asal demand | Neeche ke check IDs |
|---|---|
| Distinct problem aur title ka promise | Q01, Q02 |
| Actual example, apni calculation, original comparison | Q09–Q11 |
| Real test, screenshots aur verified measurements | Q12–Q14 |
| Official references | Q26–Q28 |
| Limitations, common mistakes, actionable solution | Q31, Q35, Q38, Q40 |
| Existing post repeat hona | Q20, Q51 |
| Affiliate basis | Q57–Q58 |
| Generic intro remove karna | Q06 |

### Poore 60 questions

#### A. Reader aur search intent

1. **Q01** Kya post ek distinct reader problem solve karti hai?
2. **Q02** Kya title ka promise body aur conclusion mein fulfill hua?
3. **Q03** Kya shuru ke paragraphs se reader ko seedha useful jawab milta hai?
4. **Q04** Kis reader, audience ya situation ke liye article likha gaya?
5. **Q05** Jahan zaroori hai, beginner aur advanced reader ki requirements alag samjhayi hain?
6. **Q06** Kya generic introduction hata dene se meaning intact rahega aur value jaldi milegi?
7. **Q07** Kya reader ke natural next question ka relevant jawab maujood hai?
8. **Q08** Kya reader koi practical decision le sakta hai?

#### B. Originality aur nayi maloomat

9. **Q09** Kya original aur specific worked example hai?
10. **Q10** Kya author ki apni calculation, formula ya analysis hai aur inputs trace ho sakte hain?
11. **Q11** Kya comparison meaningful criteria aur same conditions par hai?
12. **Q12** Agar test ka claim hai to actual method aur result available hai?
13. **Q13** Agar original screenshot useful hai to kya sahi screen aur version nazar aa raha hai?
14. **Q14** Kya measurement ka unit, sample aur verification available hai?
15. **Q15** Kya site ki apni observation, interpretation ya field note reader ko naya angle deti hai?
16. **Q16** Kya table decision asaan karti hai ya sirf text repeat karti hai?
17. **Q17** Kya original checklist se reader apna kaam verify kar sakta hai?
18. **Q18** Kya interactive tool, chart, template ya downloadable resource waqai kaam aayega?
19. **Q19** Kya article common summaries se aage koi demonstrable information ya use case deta hai?
20. **Q20** Kya source ya apne purane article ko sirf rephrase kiya gaya hai?

#### C. Accuracy aur evidence

21. **Q21** Kya important factual claims ke saath supporting evidence hai?
22. **Q22** Kya numbers, totals, percentages aur calculations correct hain?
23. **Q23** Kya price ki currency, region aur relevant taxes/assumptions clear hain?
24. **Q24** Kya dates, deadlines aur time-sensitive statements current hain?
25. **Q25** Kya units aur conversions consistent hain?
26. **Q26** Kya zaroori official ya primary references available hain?
27. **Q27** Kya reference usi sentence ke actual claim ko support karta hai?
28. **Q28** Kya source current version, correct jurisdiction aur appropriate context mein hai?
29. **Q29** Kya unsupported statistics, invented quotes ya unverifiable study references hain?
30. **Q30** Kya experience, testimonial, review ya visit ka jhoota impression diya gaya hai?

#### D. Practical usefulness

31. **Q31** Kya reader instructions follow karke required action kar sakta hai?
32. **Q32** Kya prerequisites, materials ya software requirements diye gaye hain?
33. **Q33** Cost relevant ho to evidence aur assumptions clear hain?
34. **Q34** Time important ho to expected duration aur variation clear hai?
35. **Q35** Kya common mistakes aur unka solution covered hai?
36. **Q36** Kya likely failures ke liye troubleshooting hai?
37. **Q37** Kya realistic alternatives aur unke trade-offs hain?
38. **Q38** Kya method ki limitations aur inappropriate use cases clear hain?
39. **Q39** Agar expected result na mile to next safe step kya hai?
40. **Q40** Kya reader verify kar sakta hai ke result correct aya?

#### E. Editorial quality

41. **Q41** Kya ek hi point ya paragraph baar baar repeat hota hai?
42. **Q42** Kya headings apne section ki useful information explain karti hain?
43. **Q43** Kya generic AI-style phrases actual information ki jagah le rahi hain?
44. **Q44** Kya word target ke liye unnecessary padding hai?
45. **Q45** Kya tone, brand vocabulary aur audience consistent hain?
46. **Q46** Kya language, grammar aur technical terminology reader ke liye appropriate hain?
47. **Q47** Kya Urdu/Arabic direction, mixed-script numbers, links aur typography readable hain?
48. **Q48** Kya examples target country, units, language aur circumstances se relevant hain?
49. **Q49** Kya fact, estimate, opinion aur sponsored recommendation alag samajh aate hain?
50. **Q50** Kya ending mein useful next step, decision ya verification milta hai?

#### F. Site-level quality

51. **Q51** Kya doosri post same intent cover karti hai aur merge/update behtar hoga?
52. **Q52** Kya internal links relevant, working aur natural anchor text ke saath hain?
53. **Q53** Kya external links intended source tak ja rahe hain?
54. **Q54** Kya category aur tags post ki actual subject matter se match hain?
55. **Q55** Kya featured aur in-article images useful aur relevant hain?
56. **Q56** Kya stock ya illustrative image ko real test ya original evidence bataya gaya hai?
57. **Q57** Kya affiliate recommendation ka basis aur comparison method explain hua?
58. **Q58** Jahan commercial relationship hai, relevant disclosure visible hai?
59. **Q59** Kya actual author, team, reviewer aur experience honestly represent hue hain?
60. **Q60** Kya article site ke readers ko aisi value deta hai jo website ke main purpose se connected hai?

### Sawalon ko intelligently apply karne ka rasta

| Post type | Relevant evidence | Be-wajah demand se bachna |
|---|---|---|
| Recipe | Ingredients, portions, timings, substitutions, claimed tests, allergy notes where relevant | Software screenshots ya budget chart |
| WordPress error | Version, reproducible symptoms, backup, steps, rollback, proof of recovery | Travel cost ya compulsory FAQ |
| Trip guide | Actual location, season, transport, dated prices, local constraints | Fake visit aur irrelevant technical tables |
| Gardening | Climate, plant variety, space, measurement, relevant growing notes | Har post ke liye product comparison |
| Product comparison | Criteria, same basis, dated sources, first-hand vs researched, disclosures | Testing ka claim jab sirf specs available hain |
| News/explainer | Primary source, dates, uncertainty, correction link | Unrelated calculator aur invented anecdotes |
| Calculator | Units, assumptions, sample inputs, boundary results, limitations | 1,400 words ka generic intro |

**Proposed score** — originality 25, facts 20, practical usefulness 20, intent 15, editorial 10, transparency 5, links/media 5. Applicable weights normalize hon. Evidence missing ho to Pending, genuine N/A ke liye reason, undetermined item ko pass na do. Agar 28 applicable, 25 pass, 2 improve aur 1 pending hain to exact counts show karo. Weighted score bina actual weights calculate kiye invent nahi karna.

Local checks broken URLs, repetition, markers, units aur duplicate candidates flag kar sakte hain. Author ki apni research, photo ka origin, source ka meaning aur lived experience human confirm karega. Optional AI sirf suggestion de. “Guaranteed low-value safe” jaisa label nahi diya jayega.

**Worked example.** Raised garden bed ki inside measurements 120 × 60 × 25 cm hon to geometric volume 180,000 cm³ yani 180 litres hai. Agar 40-litre bags hi milte hon to 4.5 bags equivalent, poore bags khareedne par 5. Fill depth aur settling assumptions separately explain hon. Ye original calculation hai. Isse real gardening experiment claim nahi hota.

## 09 · Har niche ke liye ek hi kit

Aapko confusion thi ke har niche ke liye alag plugin banana padega. Ek plugin, selectable profiles, reusable WordPress content aur sirf relevant tools load honge. Maujooda kit mein 13 named niches aur Custom hai. 50+ specializations ka catalog long-term direction hai.

**Site Knowledge Profile** mein language, country, sub-niche, actual audience problem, brand vocabulary, editor, approved references, topical exclusions, currency, spelling, units, categories, tags, useful tools, image style aur evidence constraints hon. Custom niche ke liye owner definition ko priority.

| Niche group | Profiles ya sub-niches | Useful asset aur conditional pages |
|---|---|---|
| Home | Gardening, indoor plants, landscaping, cleaning, decor, organization, DIY, woodworking | Soil volume, watering plan, paint estimate, cleaning schedule, climate/safety notes |
| Food | Recipes, baking, meal planning, regional food, drinks, kitchen equipment | Servings, pan conversion, substitution notes, recipe testing and allergens |
| Technology | WordPress, software, Windows, mobile, PCs, programming, AI tools, troubleshooting | Versioned walkthrough, launch checklist, test methods, screenshots |
| Business | Freelancing, marketing, small business, e-commerce, remote work, productivity | Hourly rate, margin, workflow checklist, commercial disclosures |
| Education | Maths, science, language learning, careers, exam prep, study skills | Worked answers, study schedule, answer review policy |
| Travel | Destination guides, camping, hiking, road trips, budget travel | Trip budget, seasonal packing, local verification dates |
| Lifestyle | Fashion, beauty, parenting, crafts, photography, hobbies | Print sizes, templates, care and safety information |
| Pets | Cats, dogs, birds, fish, pet care | Care calendar, animal safety, veterinary scope |
| Automotive | Cars, motorcycles, EVs, maintenance, accessories | Fuel cost, maintenance planner, repair precautions |
| Entertainment | Gaming, books, films, music, sport | Version/platform details, age guidance, source and rights review |
| Specialist | Finance, health, fitness, nutrition, real estate, legal information | Regional assumptions, primary sources, qualified human review where necessary |
| Utilities | Calculators, converters, templates, comparisons, checklists | Formula, worked example, invalid input behavior, limitations, maintenance owner |
| News | Local news, explanatory reporting, fact checks | Primary evidence, dates, corrections and updates |

### Complete niche example

UK small-space vegetable gardening, beginner audience, English UK, GBP aur metric units. Possible working names “Balcony Harvest”, “Little Plot Garden” aur “The Compact Grower”. Name availability check baqi. Tagline ka example “Grow fresh food in the space you have.”

| Category | Suggested slug | Example reader question |
|---|---|---|
| Container Gardening | `container-gardening` | Balcony par kis size ka container fit hoga? |
| Vegetables & Herbs | `vegetables-herbs` | Shaded balcony ke liye kya choose karein? |
| Seasonal Planting | `seasonal-planting` | Is region mein seeds kab start karein? |
| Soil & Compost | `soil-compost` | Is planter ke liye kitna mix chahiye? |
| Plant Problems | `plant-problems` | Yellowing leaves ki likely causes kaise alag karein? |
| Gardening Tools | `gardening-tools` | Limited space mein kaun sa tool useful hai? |

Category ka localized intro, SEO title, meta description, intended reader, one pillar, supporting articles aur relevant links suggest hon. Reusable tags jaise container size ya variety sirf jahan users multiple posts discover kar saken. Empty tag pages aur repeated intent avoid karo. Existing slugs change karne se pehle migration aur redirect preview ho.

**SEO, AEO, AIO, GEO.** Reader question ka seedha jawab, clear entities, headings, comparisons, relevant internal links, visible source evidence, dates, units, accessible images aur matching structured data. Google ki [AI search guidance](https://developers.google.com/search/docs/appearance/ai-features) ke mutabiq special AI markup ya llms.txt ko mandatory signal na banao. Existing optional feature preserve. Generated answer ya ranking ka promise nahi.

## 10 · AI Writer, Rewriter, facts aur sources

**Aapka sawal.** Model ko kaise pata chalega ke website kis niche mein hai, links kahan se lane hain, images kis section mein lagani hain aur fake claims se kaise bachna hai?

**Aaj ka behavior.** `UASK_Article_Writer` title, brief, category, facts, questions, audience, country, external URLs aur internal candidates leta hai. Main article generation mein sub-angle ki wiring incomplete hai. Internal candidate pool latest 40 posts se banta hai, sorted suggestions aur bhi limited ho jaati hain. Image slots description aur ALT suggest karte hain. Automatic licensed placement alag future task hai. Current pre-publish checker owner facts se claims compare karta hai. Ye independent internet research ka proof nahi.

**Proposed sequence.** Topic → overlap review → intent → evidence gaps → owner facts → source list → outline approval → bounded section drafting → semantic and number checks → links → image selection → original contribution review → complete fact review → human sign-off → same draft save. Provider fail ho to exact last safe state aur retry part. Tags aur prompts se missing evidence hide na karo.

| Protection | Example |
|---|---|
| Meaning | “Growth reduced by 25%” se “improved by 25%” number preserve karke bhi wrong hai. |
| Conditions | Minimum/maximum, required/optional, before/after, safe/unsafe, monthly/yearly, Celsius/Fahrenheit. |
| Experience | “We tested” sirf actual evidence aur editorial confirmation par. |
| References | URL live ho aur claim genuinely support kare. Date, source title, access date aur supporting passage note karo. |
| Rewriting | Before/after diff, original restore, user approval. Protected changes silently accept nahi. |
| Internal links | Relevant older post, orphan pages aur reciprocal incoming suggestions. Self-links, irrelevant quotas aur dead pages avoid. |

**Model discussion.** Pehle Groq GPT-OSS 120B aur Gemini Flash-Lite ko test candidates maana gaya. Cerebras ka “free” label current conditions se mismatch kar sakta hai. OpenRouter free models account aur model par depend karte hain. Latest owner choice ke mutabiq model finalization later. Same 10 briefs par blind comparison mein correctness, natural flow, language, repetition, unsupported claims, instruction-following, recovery, latency aur free quota record karenge. Koi winning model benchmark ke baghair declare nahi.

## 11 · Similarity ka practical matlab

Shared WordPress foundations normal hain. Aapka genuine design concern tha ke ek hi format ki 10 sites bhi repeat na lagen. Site A “Best Indoor Plants” aur Site B “Top Indoor Plants” mein copy ko sirf paraphrase karna original contribution nahi. Behtar specialization UK balcony vegetables, low-light flats, hot/dry gardening, small greenhouses aur urban composting ho sakti hai.

Comparison mein topic intent, repeated examples, paragraph overlap, introductions, conclusions, repeated images, category structure, useful tools aur article layout dekho. Common navigation labels, accurate privacy clauses aur technical boilerplate exclude karo. Current `UASK_Similarity` setup stage ke baad remove ho sakta hai. Future comparison optional local export se ho. Private drafts, credentials aur identities default se central server par na bhejo. [Google Search spam guidance](https://developers.google.com/search/docs/essentials/spam-policies) ko scaling ke waqt yaad rakho.

## 12 · Author privacy aur editorial identity

Pehle 3 editors ki example thi. Latest clarification 6 independent operators ki hai. Setup Wizard mein owner/editor khud byline enter karega. Current name-suggestion function rehne dena hai. Editor ki existing entry ko shuffle ya rerun overwrite na kare. Genuine team byline, stable disclosed pen name, actual author ya author with real reviewer options ho sakte hain. Relative ka real naam tabhi use ho jab uska real contribution aur permission ho. Same genuine editor multiple sites par kaam kar sakta hai. Fake qualifications, imaginary experts ya invented bios create nahi karne. [Publisher representation](https://support.google.com/publisherpolicies/answer/11185754).

## 13 · Trust pages ka generic content

Aapka observation tha ke aksar website name ke siwa copy ek jaisi lagti hai. Existing generic templates mein har guide ki checking aur 1–3 business days reply jaise promises ho sakte hain. Unko publish karne se pehle owner confirmation chahiye.

**Questionnaire.** Site kis problem ke liye bani? Kis audience aur region ke liye? Content kaun likhta hai? Kya test hota hai? Source selection aur correction ka asal process kya hai? Kya affiliate income, ads, AI assistance, comments, forms, newsletter, analytics ya embedded services hain? Submitted data kahan aur kitne waqt ke liye store hota hai? Contact ka actual channel aur realistic reply process kya hai?

| Page | Useful content | Quality check |
|---|---|---|
| About | Mission, sub-niche, audience, evidence aur team | Wrong brand, fake history ya unsupported credentials nahi |
| Contact | Real address/form, correction submission instructions | Mobile form, validation aur expected delivery |
| Editorial Policy | Research, review, AI assistance, updates and corrections | Har promise real process se match |
| Privacy Policy | Actual cookies, identifiers, sharing, service providers, retention aur contact | Active services se compare, local obligations human review |
| Terms | Actual site functions, limits aur acceptable use | Irrelevant ecommerce clauses automatic na hon |
| Cookies | Active technologies, choices aur consent access | Actual consent configuration se match |
| Disclaimer | Niche risks, commercial relationships, editorial scope | Specific, prominent where needed, blanket false promises nahi |
| HTML Sitemap | Real navigation links, articles aur categories | Publish/rename ke baad current rahe |

Extra pages topic aur real practice par depend karenge. Review methodology, price sources, regional safety, recipe testing, allergy policy, corrections, affiliate disclosure, data method aur calculator limitations ko jahan appropriate ho existing page mein combine kiya ja sakta hai. Existing page ko automatic delete ya silently replace nahi karna. [Publisher privacy guidance](https://support.google.com/publisherpolicies/answer/10502938).

## 14 · Google cookie popup aur CMP

CMP yani Consent Management Platform. Aap Google ka consent message prefer karte hain. Forced settings `cookie_notice=0`, `use_google_cmp=1` preserve hongi. Custom banner option confusing ho to explanation simplify karein. Verification meta present hone se consent popup prove nahi hota. AdSense Privacy & Messaging mein appropriate message publish, applicable tag, geographic test, withdrawal control aur duplicate scripts review hon. EEA, UK aur Switzerland mein personalized ads ke liye applicable certified consent requirements ka dhyan rahe. [Google CMP](https://support.google.com/adsense/answer/16918505) · [Message setup](https://support.google.com/adsense/answer/10960768).

## 15 · Ad placement safety

Site Kit, GTM aur local snippets ka double injection detect karo. Search, 404, password, staff preview, thin archives, form submit, download buttons, game controls aur navigation ke qareeb unsafe placement inspect karo. Existing staged ads, recovery mode aur staff safeguards retain. Desktop/mobile par ad container, content overlap aur layout shift check hon. Disabled ads ko force-enable nahi karna. [Low-value inventory guidance](https://support.google.com/publisherpolicies/answer/11112688).

## 16 · Traffic quality

Sources, referral spikes, country shifts aur suspicious patterns ko available evidence ke saath flag karo. Genuine campaigns ko auto-ban nahi. Visitor identity ki unnecessary collection avoid. No purchased incentivized clicks, self-click testing ya forced ad interaction. Manual data ho to source aur date record ho. [Invalid traffic guidance](https://support.google.com/adsense/answer/1112983).

## 17 · Domain history

Agar old domain ho to previous unrelated content, inherited broken redirects, hacked pages, spam, Search Console manual actions aur security issues check karo. Safe Browsing aur owner-provided evidence useful hai. Private evidence unavailable ho to unknown. Domain age ko fixed Google approval requirement na likho. Renewal management skip karna latest decision hai.

## 18 · User-generated content

Comments, public forms, embeds aur public submissions par spam links, suspicious redirects, harmful material aur moderation check. Private Contact Inbox ko public comments ke saath mix nahi karna. Disabled comments ko fail na karo. [Publisher responsibility](https://support.google.com/adsense/answer/1355699).

## 19 · Kya remove, retain ya optional rakhna hai

**Aapka instruction.** Sirf woh cheez restrict karo jisse real issue ho. Kaam ki cheez unnecessary strictness se remove na ho.

| Treatment | Items |
|---|---|
| Stop unsafe behavior | Silent overwrite, demo publishing on AI failure, fabricated experience, false compliance badges, duplicate consent UI, paid surprises, definite AI-authorship claims |
| Preserve | Existing manual author input and suggestion function, editor, writer, scanner, Content Ops, redirect manager, Auto-ALT/WebP opt-ins, ads protections, theme, snapshots, cleanup stages |
| Optional | LLMS.txt, calculators, H5 starters, companion plugins, third-party AI reviews, extra integrations, special layouts |
| Outside current scope | Account operations, Flippa transfer automation, paid APIs, registrar management, central paid hosting and stealth tricks |

## 20 · Rejection Recovery Center

Actual rejection text aur date save karne ka option. Categories mein low-value, insufficient original content, navigation, site unavailable, incomplete ownership, other policy, account, language aur unknown. Generic response ko exact hidden cause ke taur par present na karo. Before audit compare, weakest article IDs, unsupported claims, repeated sections, inaccessible URLs aur completed fixes dikhao. Human recheck ke baad fresh evidence export ho. Cleanup se pehle export zaroor offer karo. [Site not ready guidance](https://support.google.com/adsense/answer/12176698).

## 21 · Free APIs, login privacy aur image sources

**Budget.** Additional software cost ka target $0 hai. Existing domains, hosting, internet aur hardware alag hain. Free quota unlimited nahi. Paid fallback default off. Optional cloud request se pehle destination aur bheja jane wala text clear ho. Quota finish par queue pause, progress save aur resume. Offline prompts aur manual import available hon.

**Security record.** Owner ne testing ke liye OpenRouter, Groq, Cerebras, Google AI Studio, Pixabay aur Unsplash details share ki thin. Values, IDs, partial keys aur account-specific URLs intentionally omit kiye gaye. Shared credentials ko exposed samajh kar revoke/rotate, usage check aur replacements directly settings ya server-side configuration mein enter karna owner action hai. Rotation complete assume nahi karni. Is handover mein kisi credential se live test nahi hua. API keys ko ZIP, examples, Git, screenshots, logs, browser storage, prompts ya exported JSON mein nahi rakhna.

| Service | Owner access | Proposed use |
|---|---|---|
| Groq | [Keys](https://console.groq.com/keys) · [Limits](https://console.groq.com/docs/rate-limits) | Drafting pilot if free eligibility confirmed |
| Gemini | [AI Studio](https://aistudio.google.com/apikey) · [Terms](https://ai.google.dev/gemini-api/terms) | Optional second opinion. Confidential material unpaid service ko na bhejo. |
| OpenRouter | [Keys](https://openrouter.ai/settings/keys) | Explicitly selected free options only |
| Cerebras | [Keys](https://cloud.cerebras.ai/platform/apikeys) · [Trial limits](https://inference-docs.cerebras.ai/support/rate-limits) | Trial ko permanently free na label karo |
| Pixabay | [API](https://pixabay.com/api/docs/) · [License](https://pixabay.com/service/license-summary/) | First image integration. Search cache 24h, human requests, approved local downloads. |
| Unsplash | [Apps](https://unsplash.com/oauth/applications) · [API rules](https://help.unsplash.com/en/articles/2511245-unsplash-api-guidelines) | Optional separate flow with hotlinking, attribution, download tracking. Auto-watermark skip. |
| Pexels | [API status](https://www.pexels.com/api/) | New key issuance page par pause verified. Future recheck only. |
| Search Console / Site Kit | [Search Console](https://search.google.com/search-console/) · [Site Kit](https://sitekit.withgoogle.com/) | Optional authorized access later. No blanket portfolio OAuth credentials on every install. |

## 22 · Separate manager ka faisla

WordPress plugin website setup, checks, editorial tasks aur production transition handle karega. Optional future Windows Portfolio Manager offline JSON/CSV se domains, local owner assignments, coverage, content history, repeated imagery, backups, approval outcomes, expenses aur sale status aggregate kar sakta hai. Har website independent operate kar sake. Additional mandatory plugin ya hosted subscription introduce nahi karni.

## 23 · Version control aur execution order

Aapne bade prompt mein sab changes karne ki jagah one phase at a time, old ZIP backup aur optional private GitHub offer kiya. Current project local Git mein hai aur pehle se modifications maujood hain. Baseline source aur compiled ZIP ka record separate rakho. Existing changes discard ya publish nahi karne. GitHub access ya push abhi required nahi.

Pehle audit accuracy → checker → niche → AI → media → trust → hosting → readiness → design ka schedule propose hua tha. Cleanup investigations ke baad safe deletion highest priority hui. Latest language request ko early focused patch ka scope mila. Proposed version labels aur dependency order [roadmap.md](roadmap.md) mein hain. Koi future release abhi shipped nahi.

## 24 · Pilot aur practical evidence

Pehle 5–10 useful, independently maintained sites ka pilot. Per site audience, niche, language, article count, originality, media, posting dates, actual traffic if available, indexed pages, issues, submission date, result, rejection message aur rework record karo. 20, 50, 100 tak expand karne ka faisla results aur workload par ho. Aik successful experiment se universal approval rule infer na karo. [Google AdSense site readiness](https://support.google.com/adsense/answer/7299563) aur [site approvals video](https://www.youtube.com/watch?v=lZUG0XGlZZY) reference material hain.

## 25 · Additional backlog jo bhoolna nahi

| Idea | Expected use | Roadmap |
|---|---|---|
| Content Gap Finder | Missing reader task aur next useful topic | P4 |
| Keyword cannibalization | Same intent ko merge/update decision | P3, P10 |
| Content decay | Stale information aur outdated UX | P7, P10 |
| Claim expiry | Prices, versions, seasonal facts aur deadlines | P7 |
| Source health | Dead sources aur changed references | P8 |
| Evidence library | Original measurements, screenshots, records | P3, P8 |
| Image license register | Source, creator, rights, dates and derivatives | P8 |
| Revision comparison | Changed meaning, lost claims aur restore | P7 |
| Brief generator | Research questions aur expected contribution | P4, P7 |
| Reader journey | Home se category aur answer tak actual navigation | P2, P6 |
| Publishing calendar | Har operator apni websites plan kare | P10 |
| Brand consistency | Wrong domain, title, email aur logo | P4, P5 |
| Website independence | Post-cleanup dependencies aur broken embeds | P1, P11 |
| Restore rehearsal | Staging par files plus DB recovery | P0, P1 |
| Buyer documentation | Site-specific guide, private secrets excluded | Future |
| Editorial log | Kisne kya approve kiya aur kis revision par | P3 |
| Maintenance cost | Time and ongoing spend estimate | Future |
| Revenue evidence | Domain-specific records only | Future |

## 26 · Flippa ka scope

Earning sites aur starter sites ka difference discuss hua. Seller ka personal AdSense account buyer ko transfer karne ka assumption nahi rakhna. Buyer ka apna verification aur possible transition gap explain karna. [Flippa transfer guidance](https://support.flippa.com/hc/en-us/articles/360000921895-About-transferring-AdSense-account) · [Sites reporting](https://support.google.com/adsense/answer/9973395).

Future handover preview mein AdSense, seller records, GTM/GA, GSC, Site Kit, SMTP, forms/inbox, API credentials, admin accounts, backups, affiliate IDs, Pinterest, verification, DNS tokens, licenses aur snapshot data review hon. Current production cleanup ko buyer-specific erasure ke saath mix nahi karna. **Owner ne ye module defer kiya hai.**

## 27 · Language engine ke verified gaps

Maujooda 10 language codes en, es, fr, it, de, pt, tr, id, ar, ur. 13 named niches plus Custom. Hindi editorial test ka pass hona setup language support ka proof nahi. Har language ki availability wizard aur labels se verify honi chahiye.

| Language | Dedicated sets out of 13 | Maujooda coverage |
|---|---:|---|
| Spanish | 5 | Education, technology, health, finance, food |
| French | 5 | Education, technology, health, finance, food |
| Italian | 3 | Education, technology, food |
| German | 1 | Food |
| Portuguese | 1 | Food |
| Turkish | 1 | Food |
| Indonesian | 1 | Food |
| Arabic | 1 | Food |
| Urdu | 3 | Education, technology, food |
| **Total** | **21 / 117** | **96 combinations generic fallback** |

PHP mapping check aur wizard code se pata chala ke localized `_default` list pehle return ho sakti hai. Non-English Custom mein typed topic bhi generic list ke neeche miss ho sakta hai. `UASK_Autopilot::category_names()` aur browser `getCategoryMap()` dono ko same updated source chahiye. Category description bhi natural language aur subject ke mutabiq honi chahiye.

**Reproduced.** Existing HTML mein direction missing ho to Urdu aur Arabic RTL add hua. Existing `dir="ltr"` par `lang` badal gaya magar LTR reh gaya. Generated runtime ka filter bhi same pattern use karta hai. English site with another WP locale aur stale RTL bhi test cases honge.

**Target example.** German gardening ke liye Balkongarten, Gemüseanbau, Pflanzenpflege, Erde und Kompost, Schädlinge und Krankheiten aur Gartenwerkzeuge. Urdu gardening ke liye بالکونی میں باغبانی، سبزیوں کی کاشت، مٹی اور کھاد، پودوں کی دیکھ بھال، کیڑے اور بیماریاں۔ Native review still required.

Selected site language mein navigation, category labels, descriptions, tags, article text, author text, contact, footer, trust pages, search, 404, sitemap, metadata, schema labels, ALT aur related headings aayen. WP admin aur Setup Wizard English mein reh saken. Domain extension se language force na ho. Language change par preview, stale-content warning aur manual edits preserve hon.

## 28 · Design Engine ka actual diagnosis

Bundled theme ki functions se **6 palettes, 6 visual skins, 3 font presets, 15 header presets aur 12 footer presets** count hue. Header designs already alag hain. Phir bhi `UASK_Autopilot::sanitize_identity()` header aur footer arrays se random selection kar sakta hai. Wizard randomizer font, card aur image ratio separately choose karta hai. Main `single.php`, mobile off-canvas navigation aur sidebar ke common patterns bar bar dikhte hain. Niche-aware palette akeli ye solve nahi karegi.

**Proposed experience.** Site brief ke baad 3 compatible previews. Har preview mein home, category, post aur mobile navigation dikhaye. Owner jo part pasand kare lock kare. “Show another option” sirf unlocked parts change kare. Reload par same saved choice mile. Current sites update par layout change na karein.

| Audience | Header aur navigation | Article aur sidebar | Typography aur imagery |
|---|---|---|---|
| UK balcony gardener | Season, space, plant problem | Growing conditions, example, monthly checklist | Soft greens, soil neutrals, readable serif headings, useful close-ups |
| WordPress troubleshooter | Search first, platform, version | Symptoms, numbered steps, rollback, sticky contents on wide screens | System sans, code monospace, original annotated screenshots |
| Recipe reader | Ingredient, meal, time | Jump to recipe, servings, ordered instructions | Warm colors, ingredients in readable list, step images |
| Travel planner | Destination, season, route | Route table, dated cost assumptions, trip resources | Spacious editorial type, landscape photography |
| Finance or business reader | Services, tools, topics | Calculation, source dates, limitations, comparison | Quiet high contrast, tabular numerals, restrained charts |
| Student | Course, subject, level | Worked examples, exercise, answer explanation | Clear headings, short readable lines, diagrams |
| DIY or repair | Difficulty, tools, project | Materials, cautions and numbered stages | Strong step labels, diagrams, uncropped instructions |
| Pets | Species, age, care topics | Care routine, warning signs, professional review where needed | Friendly typography, genuine photography |
| Gaming | Platform, genre, guide | Controls, version, accessibility | Optional dark appearance, restrained effects, no misleading play buttons |
| Urdu/Arabic | Correct start edge, keyboard focus, logical icons | Natural paragraph flow, mixed-script URLs and figures | Script-compatible local fonts, extra line height, no letter clipping |

Previous ideas included 25+ desktop headers, 15+ mobile, 20+ footers, 20+ home layouts, 12+ article templates, 12+ sidebars, 15+ navigation and font combinations, 10+ category views, 20+ cards, 12+ featured-image treatments, 8+ contents styles, 10+ author boxes, 10+ related layouts and 50+ palettes. Ye wishlist hai. Pehle 3 strong complete families ka proof karna sensible hai. 10 project previews ka comparison real differences highlight kare. Har site ka entire UI mathematically unique hone ka claim nahi.

## 29 · Beautiful aur fast fonts

**Owner ki priority.** Reader ko acha lage, pages fast load hon aur har site same typeface jaisi feel na ho.

- Default local system stacks. Theme ki taraf se zero font downloads ka target. “0 ms” ko zero network requests ki shorthand samjho. Rendering aur system font selection time zero hone ka promise nahi.
- English editorial mein Georgia aur system sans, tech mein clean system sans aur monospace code, data mein tabular figures. Heading weight, widths, spacing, rhythm aur paragraph lengths site ke mutabiq.
- Urdu aur Arabic ke liye available local glyph coverage check karo. Installed Naskh/Nastaliq font assume na karo. Real text sample mein joined letters, diacritics, numbers aur mixed punctuation dekho.
- Optional licensed self-hosted WOFF2 ko sirf future explicit opt-in. Default remote Google Fonts, font CDN aur icon-font request avoid. [Font performance guidance](https://web.dev/articles/font-best-practices).
- Preview 320, 390, 768 aur desktop par. Real field data ho to 75th percentile LCP ≤ 2.5s, INP ≤ 200ms aur CLS ≤ 0.1 as performance goals. Lab result aur actual visitor data alag. [Web Vitals](https://web.dev/articles/vitals).

## 30 · Article ke andar images aur domain watermark

Owner article ke relevant sections mein actual image placement chahta hai. Featured image field aur ALT suggestions se aage jaana hai.

1. Article ka H2, intent aur required evidence dekho. Generic stock decoration optional. Original screenshot, diagram ya no image bhi valid outcome.
2. Existing media library → owner upload → Pixabay search preview. Har candidate ke saath source, creator, rights aur duplicate warning.
3. Owner approved photo hi local import. Valid MIME, size, pixel dimensions, orientation, file integrity, transparent PNG aur safe redirects handle karo. Original separate rakho.
4. **Domain watermark** default-off, site setting plus per-image override. Current public host ka normalized preview, e.g. `example.test`. Optional www, corner, padding, size, opacity aur light/dark contrast. Domain URL path, tracking string aur admin email kabhi include na ho.
5. Watermark sirf permitted derivative par. Owner-owned images safest default. Stock license unclear ho to skip. Brand ko photographer credit ya photo ownership claim na banao. Existing watermark remove nahi karna. Unsplash API flow par automatic local stamping nahi.
6. Original kabhi overwrite nahi. Modified image ki nayi copy, source ID aur settings version rakho. Same image par second run mein double stamp nahi. Switch off, replace ya rollback possible. Thumbnail, WebP aur responsive sizes preview karo.
7. Chart label, face, ingredients, screenshot control aur citation par watermark overlap ho to move ya skip. Technical evidence natural resolution mein readable ho.
8. Native WordPress image block, width/height, responsive variants, relevant caption, localized ALT. Decorative image ko empty ALT mil sakta hai. Domain watermark text ko har ALT mein stuff nahi karna.
9. Cleanup ke baad asset aur article placement independent rahen. Repeated save par duplicate image ya orphan attachment avoid. Deleted original article par shared media automatically purge nahi karna.

## 31 · Niche-aware graphs, charts aur diagrams

Graph tab jab woh question answer kare. Data ya source missing ho to placeholder, human input ya chart skip.

| Niche | Suitable visual | Kab skip karna hai |
|---|---|---|
| Gardening | 3 bed sizes ka calculated litres comparison | Ek simple number text mein clear ho |
| WordPress | Same device par measured before/after timings | Real logs ya comparable baseline na ho |
| Food | Servings to quantity table ya illustrated technique | Nutrition numbers verified na hon |
| Finance | Formula-based scenarios with assumptions | Return predictions bina evidence |
| Travel | Dated route budget breakdown | Currency aur date unclear |
| Education | Labeled geometry diagram ya worked equation | Chart concept ko unnecessarily complex kare |
| Narrative | Timeline agar actual dates meaningful hain | Pure opinion ke liye artificial statistics |

Har chart ke peeche input data, units, source, date, method, sample aur limitations available hon. Direct labels, color ke ilawa distinction, plain-language takeaway aur accessible table. Static local output ya safe server-rendered markup prefer. Heavy frontend chart library har page par load na ho. [Accessible complex images](https://www.w3.org/WAI/tutorials/images/complex/).

## 32 · Six computers aur six real operators

**Latest correction purani role allocation ko replace karti hai.** 5 worker machines i5 4th generation aur 16 GB RAM each. Main PC i5 8th generation, GTX 1060 6 GB aur 20 GB RAM. Owner-reported specifications hain.

Har operator apne PC par assigned site ka brief, niche, language, design, category setup, content research, writing, editing, images, publishing, audit, export aur safe cleanup kar sakta hai. Kisi ek bande ko sirf images ya doosre ko sirf research par bind nahi karna. Cross-review zaroorat ke mutabiq. No shared administrator password. Per-site accounts aur least required permissions. URL, author aur recovery state ek site se doosri par leak na hon.

Optional local experiment main PC par small quantized model, e.g. [Qwen3 4B](https://ollama.com/library/qwen3:4b). Hardware suitability driver aur actual memory tests se verify hogi. Worker machines ka primary path normal WordPress browser hai. Main PC band hone se baaki operators ka kaam nahi rukna chahiye. Koi paid upgrade abhi required nahi.

## 33 · Cleanup aur deletion ka asal issue

**Aapka concern.** Apply se pehle deep audit dekh ke plugin delete karna hai. Articles, design, verification, images, messages aur future publishing safe rehni chahiye.

| Operation | v2.3.0 mein kya hota hai | Important consequence |
|---|---|---|
| Normal WordPress deactivate/delete | Deactivation rewrite rules flush karti hai. Package mein standard uninstall hook ya uninstall.php nahi. | UASK ka Stage 3 migration automatically nahi chalta. Existing MU ko verify kiye baghair assume na karo. |
| Stage 1 | 11 listed entries. Wizard, installer, bundled ZIP, brand builder, Autopilot, blueprints, setup similarity aur starter tools remove. | Already installed theme alag jagah hai. Writer aur audit available rehte hain. |
| Stage 2 | Stage 1 aur 14 audit/AI entries remove. Scan jobs aur writer recovery state purge. | Runtime, contact form, inbox, IndexNow available. AI keys option reh sakta hai. |
| Stage 3 | MU generate → files install → specific pages adapt → ads/SEO fallback → purge → optional inbox drop → main plugin delete. | WordPress mein small active runtime baqi rehta hai. Full plugin-free state nahi. |

**MU** ka matlab must-use plugin hai. `wp-content/mu-plugins/uask-runtime.php` automatic load hota hai. [WordPress explanation](https://developer.wordpress.org/advanced-administration/plugins/mu-plugins/). Current Stage 3 SEO, schema, Open Graph, virtual endpoints, ads hooks, redirects, image hooks, language helpers, WebSub aur compact settings preserve karne ke liye designed hai. IndexNow auto-push aur editorial tools removed. Normal WordPress publishing mumkin hai. Writer aur checker khud baqi nahi rehte.

### Risk register aur jawab

| ID | Issue | Safe plan |
|---|---|---|
| C01 | Ordinary delete migration bypass karta hai. | Active state ke mutabiq clear warning, recommended workflow aur recovery instructions. Manual FTP deletion ko plugin guarantee nahi kar sakta. |
| C02 | `contact-us` par exact shortcode CF7 ya mailto mein convert ho sakta hai. Dusre slugs ya embeds miss ho sakte hain. | Saved IDs aur real usages discover karo. Working replacement verify. Owner opt-in ke baghair form-to-email downgrade nahi. |
| C03 | Optional Contact Inbox table drop irreversible hai. | Default preserve. Separate export, row count, recheck, explicit confirmation. Table bache to bhi UI chalegi, ye assume na karo. |
| C04 | `html-sitemap` ka content static ban sakta hai jabke MU shortcode present hai. | Dynamic rendering retain. New post, renamed term aur removed content ke baad verify. XML alag test. |
| C05 | Runtime write ke baad page changes ya final deletion fail ho sakti hai. | Durable operation journal, reversible steps, existing MU backup, resume, truthful partial status. |
| C06 | Stage 2 mein AI key option reh sakta hai. | Safe credential-removal choice pehle do. External constants, backup copies aur vendor-side revocation ka status alag. |
| C07 | DeepScan report aur writer session mapping clear ho sakti hai. | Export, finish drafts, stale worker lock check aur unresolved merges blocker. |
| C08 | Current snapshot SEO/design/menu/language/redirect/contact subset hai. | Files + database backup aur restore rehearsal. Snapshot ko full recovery guarantee na banao. |
| C09 | ads.txt physical sync ka boolean migration ke andar decisive nahi. | Public root evidence aur valid virtual fallback verify. Legitimate no-ID site par correct N/A. |
| C10 | Pending locks, stale caches, conflicting MU ya successful file parse ke baad runtime load mismatch. | Preflight, ownership marker, version, isolated boot, separate HTTP request, cache refresh aur baseline diff. |

**Abhi ka safest operational decision.** Agar roz nayi posts Writer ke saath bana rahe hain to full tools rakhein. Built-in inbox required ho aur heavy tools ka kaam khatam ho to tested backup ke saath Stage 2 evaluate karein. Stage 3 tab jab form, live verification, dynamic navigation aur independent post-publish flow prove ho. Complete independence future opt-in rahegi. Review se pehle plugin delete karna owner ka operational preference hai, Google approval ki verified condition nahi.

## 34 · Technical evidence aur safeguards

### Is documentation review ke checks

- Plugin ZIP aur bundled theme ZIP CRC check successful. Packaged PHP, JS aur CSS ko source se compare karne par zero mismatches mile.
- PHP 8.3.37 isolated in-memory check mein `build_mu_runtime_code()` 75,612 bytes, ceiling 102,400 aur 26,788 bytes available. `TOKEN_PARSE` successful. Stage 1 ke 11 aur Stage 2 ke 14 manifest entries current source mein present the.
- 21/117 direct category matches aur Urdu/Arabic LTR failure reproduce hue. 15 header, 12 footer, 6 skin, 6 palette aur 3 font function counts verify hue.
- Pichle isolated hook test mein 36 registered callbacks, sitemap shortcode present aur contact shortcode absent record hua tha. WordPress staging deletion, current hosting, provider calls, live CMP, email receipt aur visual performance tests is documentation review mein run nahi hue.
- Main v2.3.0 ZIP SHA-256 `f8e9dcab0a328729085de5ba6fb0b136308d8769e1af71c823ce9b957443af7e`.
- Bundled theme ZIP SHA-256 `caee98d7612d7b33199f8da437b5deb979069b2c36d932b905acf3a8c6407bb6`.

### Locks

Empty `default_api_keys()`, Google CMP forced, hero default 0, Setup Wizard aur Contact Inbox CSS locked, 15-article advisory, Auto-WebP aur Auto-ALT default 0, DB claim leases, merge recovery, protected rewrites, draft recovery, Stage 3 size cap aur allowed scope. Theme front end aur locked admin CSS ko confuse na karein. Screenshots, credentials aur demo/debug artifacts distribute nahi karne. Old ZIP backups preserve. Existing working tree ko reset nahi karna.

## 35 · Latest owner request aur mera jawab

### Aapki latest baat ka complete record

1. Aaj ki long discussion, pehle recommendations, follow-ups, explanations, 60 questions, corrections aur practical choices ek detailed Markdown file mein preserve karo.
2. Separate `roadmap.md` mein poora execution plan aur koi point miss na hone dene ka tareeqa rakho.
3. Current niche design, headers, footer, sidebar, article look aur mobile navigation satisfactory nahi. Beautiful aur fast fonts chahiye.
4. Multilingual problems intelligently fix hon. English setup ke baad poori public site selected language mein ho.
5. Articles mein relevant images place hon, optional domain watermarks hon aur useful graphs/charts sirf relevant niches mein use hon.
6. 6 computers par 6 actual log independently zero se complete website tak kaam karte hain. Role-based assembly line ka pehla suggestion replace karo.
7. Cleanup risk list ko implementation plan mein rakho. Approval se pehle deletion useful functionality na le jaye. Continued publishing possible rahe.
8. Plugin Antigravity se start hua tha. Baqi development kis se karwani chahiye?

### Mera jawab aur future handover

**Main isi existing codebase par baqi development kar sakta hoon.** Antigravity par wapas jana technical requirement nahi hai. Aap independent second review ke liye usay use kar sakte hain. Ek release ka primary editor ek hi rakhein, taa ke same files ki parallel copies conflict na karein. Har fix ka evidence aur rollback version names se zyada important hai.

Meri recommendation hai ke pehle current baseline preserve ho. Safe cleanup aur multilingual corrections ko alag focused work units mein verify karein. Phir 3 complete niche previews actual content ke saath desktop aur mobile par compare karein. Default fonts local hon. Har image ka original recoverable ho. Graph ke liye source aur useful reader question ho. Six-person workflow kisi central PC par depend na kare.

Is discussion record ka deliverable yeh file aur [roadmap.md](roadmap.md) hain. Roadmap implementation aur tests track karega. Future edit ko complete sirf tab mark karein jab actual source, build, verification aur limitations record ho jayen.

### Aakhri confirmation aur delivery

**Owner ka final jawab** — “Pehle dono MD files aur detailed plan. Code next phase mein.”

**Delivery ka nateeja** — Is record mein 35 discussion topics, original 15 points ki mapping, 60 adaptive questions, 22 audit findings aur 10 cleanup risks hain. Roadmap mein 14 planning rows, file references, test examples, release checks, six-person procedure aur restart instructions hain. Implementation pending hai. Kisi API key ko use nahi kiya. Existing project source, theme, distribution aur backups ke contents unchanged verify hue.

**Us waqt ka plan** — P0 mein v2.3.0 backup verify karna, phir P1 mein isolated WordPress par safe cleanup. Multilingual repair ke liye separate ML work unit rakha hai. Agar owner pehle ML choose kare to P0 ke baad isi se start kar sakte hain. Antigravity se migration ki koi zaroorat nahi. Is folder aur dono documents se Codex development continue kar sakta hai.

### Interruption ke baad dobara verification

**Aapka sawal** — Pichla task beech mein stop hua tha. Kya koi point miss hua? GitHub ka link dena hai ya version control isi folder mein ho sakta hai? Kitne phases hain?

**Jawab** — Dono original MD files ke full SHA-256 pehle record kiye gaye values se match hue. 35 sections, Q01–Q60, A01–A22 aur C01–C10 present the. Design, fast local fonts, native categories aur RTL, in-post media, optional watermark, useful graphs, 6 independent operators aur safe deletion ki requests mil gayin. Yeh detailed record hai. Har chat message ka lafz-ba-lafz transcript ya private API values ismein shamil nahi hain.

**Jo cheez pending thi** — Current working source aur installer v2.3.0 hain. Local main branch ka latest commit `426cc52` abhi v2.2.0 dikhata hai. GitHub origin pehle se configured hai. Koi naya link, personal token, login ya push is local checkpoint ke liye required nahi. Live remote ka status verify nahi kiya gaya.

**Local decision** — Versioned ZIP installer ke liye hai. Offline Git bundle source, tests, review reports aur dono planning documents ke liye hai. Usmein plan update se pehle aur baad ki copies milengi. Main branch aur pehle se maujood edits intact rahenge. Restore hamesha ek nayi directory mein karein. Site ka live database, uploads aur contact messages in dono artifacts mein nahi hain.

**Phase count** — 12 planned units mein P0 preparation aur 11 implementation units hain. ML ko separate gina hai. P11 optional aur F future mila kar roadmap mein 14 rows hain. Us waqt installer aur source checkpoint tayyar the. Is ke baad ka status neeche hai. Current progress aur recovery instructions [roadmap.md](roadmap.md) mein dekhein.

### 23 December 2026 · Phase 0 ka nateeja

**Owner ki hidayat** — Phase 0 start karein. Har phase ke baad dekhein ke purani functionality aur project ka asal goal safe hain. Article Writer ke models aur final adjustments tamam 12 planned units ke baad karne hain.

**Kya verify hua** — Local WordPress par fresh v2.3.0 setup, configured v2.2.1 se upgrade aur alag installation par backup restore test hua. Database aur 3,391 files match hui. Wizard ke 6 steps aur 9 admin areas desktop aur mobile width par dekhe. Screenshots, settings, checks aur rollback ka record [Phase 0 report](dist/PHASE-0-REPORT.md) mein hai.

**Kya baqi hai** — Existing Privacy Policy draft ko review kiye baghair site ko ready na samjhein. Mobile Inbox ki table wide hai. Single-page feed ki pagination PHP deprecation deti hai. Plugin upgrade ke baad installed theme apni purani version par rahi. Production code aur locked CSS abhi unchanged hain. Agla phase P1 cleanup safety aur recovery hai. P7 mein current models par safeguards test honge. Model comparison 12 units ke baad hoga.

### Phase 1 · Cleanup aur recovery

**Owner ki hidayat** — Phase 0 verify karna, plugin ki tamam files pehle parhna aur deliverables isi project mein rakhna. Is dafa sirf Phase 1.

**Nateeja** — Starting source ki 46 text files aur 27,274 lines par automated scan kiya. Cleanup aur us se jure code ki focused manual review ki. [Phase 1 report](dist/UPDATE-REPORT-v2.3.1.md) mein C01–C10 ka result, commands, recovery aur live checks ki limits hain. Direct Stage 3 aur Stage 1 → 2 → 3 disposable WordPress par test hue. Stage 3 ki JSON receipt mein inventory aur runtime hashes match hue. Private test message aur API setting ki test value receipt mein nahi aayin.

**Owner ke liye decision** — Writer chahiye ho to Stage 1 par rukna hai. Built-in contact form, Inbox ya IndexNow chahiye hon to Stage 2 par rukna hai. Stage 3 mein MU active rehta hai. Regular plugin delete karne se pehle files aur database ka restore point aur independent contact delivery verify karein. Privacy Policy draft ko khud review karke publish karein. Ordinary Plugins → Delete se ye handoff nahi chalta.

**Agla kaam** — P2 audit aur hosting checks abhi shuru nahi kiye. Writer models aur final tuning 12 units ke baad.

## 36 · Phase 2 · 26 December 2026

Owner ne next phase aur continuation maangi. [v2.3.2 audit report](dist/UPDATE-REPORT-v2.3.2.md) aur [local checks](raw/phase2/verification.txt) save hue. P0, P1 aur P2 mila kar 3/12 local units ho gaye.

201 records ke test mein aakhri article ka marker pakra gaya. Ek URL unavailable tha, is liye 200/201 public coverage par ready ka signal nahi mila. Pehle DeepScan chalana hai. Scan ke baad owner inbox, author, backup aur CMP ki asal verification karega. Host ki real mail delivery, Google crawler aur regional popup abhi manual checks hain.

Setup mein starter default skip rahega. Opt-in karne par draft banta hai aur existing post preserve hoti hai. AI failure par demo publish nahi hota. Reports cleanup se pehle export kar lein. Stage 3 ke baad MU active rehta hai.

Agla kaam ML v2.3.3 hai. Local backup aur private Git bundle rakhein. Design, Original Contribution Checker aur model selection is release ka hissa nahi hain.

## 37 · ML v2.3.3 · 26 December 2026

Owner ne agla phase shuru karne ko kaha. [Multilingual repair](dist/UPDATE-REPORT-v2.3.3.md) aur [verification](raw/ml/verification.txt) save ki. Ab 4/12 units local tests se guzar chuke hain.

117 mein se 21 dedicated combinations thay. Ab 117 ke apne topics hain. English aur Custom ko mila kar 140 lists test huin. Wizard English mein rehta hai. Language ya niche badalne ke baad manually likhe huay naam, Step 5 ki copy aur existing menus review karein. Pehle se published articles automatically translate nahi hote.

Urdu page mein lambi heading ki wajah se 390 px screen par 662 px width mili. Breadcrumb wrapping ke baad 390 px verify hua. Regular aur MU ke language checks match huay. Existing AdVantage Press parent ko 2.3.3 par update karne se pehle custom edits aur website ka backup rakhna hai. Naye labels ki native editorial checking abhi baqi hai.

Agla phase P3 Original Contribution Checker hai. Writer model ka faisla 12 units ke baad rahega.

## 38 · P3 v2.4.0 · 26 December 2026

Owner ne kaha tha ke har post par sawal uski niche aur maqsad ke mutabiq lagne chahiye. Recipe ko software screenshot ya calculator ko lamba intro dene ka target nahi mila. Local checker Q01–Q60 mein se relevant sawal kholta hai. Editor N/A sawal bhi wajah likh kar wapas la sakta hai. Content ka asal faida aur claim ki tasdeeq insaan ke paas hai.

Posts mein Check Now saved post dekhta hai. Edit Post ke neeche Meta Boxes khol kar Original Contribution Checker mein Preview editor text, Check Now aur Save review alag kaam karte hain. Editor ki private notes apne aap publish nahi hoti. Score confirmed editorial progress hai. Approval ka percentage nahi hai. Agar critical issue ho to pehle evidence dekhein.

Stage 1 ke baad checker chalta hai. Stage 2 ya direct Stage 3 se pehle Export private reviews download karein. Purane notes ka automatic archive nahi banta. Raw text ke bajaye status, profile, evidence digest, reviewer aur uski notes save hoti hain. Detailed evidence aur limits [P3 report](dist/UPDATE-REPORT-v2.4.0.md) mein hain.

P4 mein niche profiles, topic map aur localized taxonomy aayenge. Model selection 12 units ke baad hi rahega.
