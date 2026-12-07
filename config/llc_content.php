<?php

// Public marketing content for the LLC storefront. Fees are approximate, always confirmed before filing.
return [

    'states' => [
        'wyoming' => [
            'name' => 'Wyoming', 'icon' => '🏔️', 'tag' => 'Low cost, strong privacy',
            'best_for' => 'Online businesses, freelancers and holding companies that want low yearly costs.',
            'annual_usd' => 60, 'annual' => '$60 minimum (annual report licence tax)', 'state_tax' => 'No state income tax', 'privacy' => 'High, members are not listed publicly',
            'speed' => '1-3 business days',
            'pros' => ['No state income tax and no franchise tax', 'Low yearly cost', 'Strong asset protection laws', 'Owner names are not required in public filings'],
            'cons' => ['Less well known than Delaware to some investors', 'Needs a Wyoming registered agent'],
            'intro' => 'Wyoming was the first state to create the LLC and is a favourite for non-US founders because it is cheap to keep and easy to maintain.',
        ],
        'delaware' => [
            'name' => 'Delaware', 'icon' => '🏛️', 'tag' => 'Investor and startup standard',
            'best_for' => 'Startups planning to raise money, and companies that want the most established business courts.',
            'annual_usd' => 300, 'annual' => '$300 annual LLC tax', 'state_tax' => 'No state tax on income earned outside Delaware', 'privacy' => 'Good, members are not listed publicly',
            'speed' => '2-5 business days',
            'pros' => ['Most trusted by investors and banks', 'Court of Chancery handles business disputes', 'Flexible company law', 'Well understood worldwide'],
            'cons' => ['Higher yearly tax than other states', 'Annual tax is due every June 1'],
            'intro' => 'Delaware is the default choice for venture-backed companies. If you plan to raise capital, it is usually the safest choice.',
        ],
        'new-mexico' => [
            'name' => 'New Mexico', 'icon' => '🌵', 'tag' => 'No annual report',
            'best_for' => 'Small online businesses that want the lowest possible upkeep.',
            'annual_usd' => 0, 'annual' => '$0, no annual report or yearly fee', 'state_tax' => 'State income tax only if you operate in New Mexico', 'privacy' => 'High, members are not listed publicly',
            'speed' => '3-7 business days',
            'pros' => ['No annual report and no yearly state fee', 'Low formation fee', 'Owner names are not public', 'Simple to maintain'],
            'cons' => ['Slower filing than some states', 'Less known outside the US'],
            'intro' => 'New Mexico is one of the cheapest states to keep an LLC alive, because there is no annual report to file.',
        ],
        'florida' => [
            'name' => 'Florida', 'icon' => '🌴', 'tag' => 'Good if you operate in Florida',
            'best_for' => 'Businesses with real activity, customers or staff in Florida.',
            'annual_usd' => 138.75, 'annual' => 'About $138.75 annual report', 'state_tax' => 'No personal income tax', 'privacy' => 'Medium, annual report lists managers',
            'speed' => '2-5 business days',
            'pros' => ['No personal state income tax', 'Fast and clear process', 'Useful if you actually work in Florida', 'Large local market'],
            'cons' => ['Annual report is due between January 1 and May 1', 'Manager or member names appear in public records'],
            'intro' => 'Choose Florida when your business has a real presence there. For a purely online company, Wyoming or New Mexico usually cost less.',
        ],
        'texas' => [
            'name' => 'Texas', 'icon' => '⭐', 'tag' => 'Big market, no income tax',
            'best_for' => 'Companies serving Texas customers, or founders who want a large, business-friendly state.',
            'annual_usd' => 0, 'annual' => '$0 fee, yearly franchise tax report (often no tax due)', 'state_tax' => 'No personal income tax', 'privacy' => 'Medium, annual report lists managers',
            'speed' => '3-5 business days',
            'pros' => ['No personal state income tax', 'Business friendly courts and economy', 'Franchise tax usually $0 under the no-tax-due threshold'],
            'cons' => ['Higher formation fee', 'Yearly franchise tax report is required even if no tax is due'],
            'intro' => 'Texas has a higher one-time filing fee, but low yearly costs for small companies and a very large market.',
        ],
    ],

    'services' => [
        'ein' => [
            'name' => 'EIN (Tax ID)', 'icon' => '🧾', 'short' => 'Your US company tax number from the IRS.',
            'body' => ['An Employer Identification Number (EIN) is the tax ID of your company. Banks, payment providers and marketplaces ask for it.',
                'Non-US owners do not need a Social Security Number. The EIN can be obtained with a foreign owner, but the IRS process takes a few business days.'],
            'steps' => ['Your LLC is approved by the state', 'We prepare the IRS SS-4 application for you', 'The IRS issues your EIN', 'Your EIN letter (CP 575) is uploaded to your dashboard'],
            'faq' => [['Do I need an EIN?', 'Yes, to open a US business bank account, accept payments and file US taxes.'], ['How long does it take?', 'Usually 1-5 business days after your LLC is approved, depending on the IRS.']],
            'match' => 'ein',
        ],
        'itin' => [
            'name' => 'ITIN', 'icon' => '🪪', 'short' => 'A US tax ID for people who cannot get an SSN.',
            'body' => ['An Individual Taxpayer Identification Number (ITIN) is a personal tax number for people who need to file US taxes but cannot get a Social Security Number.',
                'It is different from an EIN. The EIN belongs to the company, the ITIN belongs to a person.'],
            'steps' => ['You send passport copy and details', 'We prepare Form W-7 and the required supporting papers', 'The IRS reviews the application', 'You receive your ITIN by mail from the IRS'],
            'faq' => [['Do I need an ITIN for my LLC?', 'Not always. Many single-member LLCs owned by non-US persons have no US tax filing duty beyond Form 5472. We will tell you what applies.']],
            'match' => 'itin',
        ],
        'registered-agent' => [
            'name' => 'Registered Agent', 'icon' => '📬', 'short' => 'A real US address for legal and state mail.',
            'body' => ['Every LLC must have a registered agent in its state of formation. This is a person or company that receives legal papers and official state notices for your company.',
                'We scan official mail and upload it to your dashboard so you never miss a deadline.'],
            'steps' => ['We appoint a registered agent when we file', 'Official mail is received at the agent address', 'We scan and upload it to your dashboard', 'You are notified by email'],
            'faq' => [['Can I be my own agent?', 'Only if you have a physical address in the state. Most non-US founders use a professional agent.'], ['Is it renewed every year?', 'Yes, you will receive a reminder before renewal.']],
            'match' => 'agent',
        ],
        'operating-agreement' => [
            'name' => 'Operating Agreement', 'icon' => '📄', 'short' => 'The rulebook of your LLC.',
            'body' => ['An operating agreement states who owns the company, how decisions are made and how profit is shared.',
                'Banks and payment providers often ask for it. It also protects the limited liability of the owner.'],
            'steps' => ['You confirm ownership details', 'We prepare the agreement', 'You review and sign it', 'The signed copy is saved to your dashboard'],
            'faq' => [['Is it required by law?', 'Not in every state, but it is strongly recommended and often requested by banks.']],
            'match' => 'operating',
        ],
        'annual-compliance' => [
            'name' => 'Annual Compliance', 'icon' => '📅', 'short' => 'Stay in good standing, year after year.',
            'body' => ['Most states require an annual report or yearly fee. Missing it can lead to penalties, or to the company being dissolved.',
                'Your dashboard shows your next due dates and we remind you before they arrive.'],
            'steps' => ['We record your filing and renewal dates', 'We remind you in advance by email and dashboard', 'You confirm and we file for you', 'Your updated good-standing proof is uploaded'],
            'faq' => [['What happens if I miss a deadline?', 'The state can add late fees and may administratively dissolve the LLC.']],
            'match' => 'compliance',
        ],
        'boi-report' => [
            'name' => 'BOI Report', 'icon' => '🛡️', 'short' => 'Beneficial ownership information filing.',
            'body' => ['The Corporate Transparency Act introduced a Beneficial Ownership Information (BOI) report to FinCEN. The rules and who must file have changed several times.',
                'Contact us before filing. We will tell you whether your company is currently required to report, based on the latest FinCEN guidance.'],
            'steps' => ['We check the current FinCEN rules for your company', 'If required, we collect the owner details', 'We prepare and submit the report', 'You receive the confirmation'],
            'faq' => [['Is it required for every LLC?', 'Requirements changed in 2025 for many companies. We check the latest rules for your case.']],
            'match' => 'boi',
        ],
    ],

    'articles' => [
        'can-non-us-residents-form-an-llc' => [
            'title' => 'Can a non-US resident form a US LLC?', 'read' => '4 min', 'date' => '2026-01-10',
            'excerpt' => 'Yes. You do not need to live in the US, and you do not need a Social Security Number.',
            'body' => ['Yes. Any person in the world can own a US LLC. You do not need a US visa, a US address of your own or a Social Security Number.',
                'You need a state to register in, a registered agent, a company name that is available, and a few details about the owner. After the state approves the company, you can apply for an EIN.',
                'Keep in mind that owning an LLC does not remove tax duties. A foreign-owned single-member LLC usually files Form 5472 with a pro-forma 1120 each year, even when it earns nothing. Talk to a qualified tax adviser about your own situation.'],
        ],
        'wyoming-vs-delaware-vs-new-mexico' => [
            'title' => 'Wyoming vs Delaware vs New Mexico: which state should you choose?', 'read' => '5 min', 'date' => '2026-01-18',
            'excerpt' => 'A simple way to choose a state for your online business.',
            'body' => ['If you want the lowest yearly cost, look at New Mexico (no annual report) and Wyoming (about $60 a year).',
                'If you plan to raise money from investors, Delaware is the most familiar choice, though it has a $300 yearly tax.',
                'If you actually operate in a state, such as Florida or Texas, forming there can be simpler than registering as a foreign company later.',
                'Fees change, so we always confirm the current amount before we file.'],
        ],
        'ein-for-foreign-owners' => [
            'title' => 'How to get an EIN as a foreign owner', 'read' => '3 min', 'date' => '2026-02-02',
            'excerpt' => 'What the IRS needs, and how long it usually takes.',
            'body' => ['An EIN is the tax number of your company. Without an SSN, the application is made on paper using Form SS-4 by fax or mail, or by phone for international applicants.',
                'You need the LLC name, the state, the address, and the details of the responsible party.',
                'It normally takes a few business days. We prepare and submit the application for you and upload the EIN letter to your dashboard.'],
        ],
        'open-a-us-business-bank-account-from-abroad' => [
            'title' => 'How to open a US business bank account from abroad', 'read' => '4 min', 'date' => '2026-02-15',
            'excerpt' => 'What you need before you apply, and why an EIN comes first.',
            'body' => ['Most US business accounts need the LLC documents, the EIN letter, the operating agreement and an ID of the owner.',
                'Some providers are online-first and open accounts without a US visit. Approval is always decided by the bank, not by us.',
                'Prepare a clear description of your business and your expected monthly volume. Clear answers help the review go faster.'],
        ],
        'non-resident-roadmap-us-llc' => [
            'title' => 'The non-resident roadmap: from idea to a working US company', 'read' => '5 min', 'date' => '2026-03-10',
            'excerpt' => 'Six steps, in order, for founders who live outside the US.',
            'body' => ['1. Choose a state. For most online businesses this is Wyoming, New Mexico or Delaware.',
                '2. Pick a company name and form the LLC. A registered agent in that state is required.',
                '3. Get your EIN. This is the tax number of your company.',
                '4. Prepare the operating agreement and keep your company records together.',
                '5. Open a US business bank account or payment account. The provider decides on approval, and it can take weeks for non-US owners.',
                '6. Calendar your yearly duties: the state annual report, registered agent renewal and the federal filings that apply to you.',
                'Your GoFounda dashboard follows these steps and reminds you of the yearly dates.'],
        ],
        'llc-annual-compliance-checklist' => [
            'title' => 'LLC annual compliance checklist', 'read' => '3 min', 'date' => '2026-03-01',
            'excerpt' => 'Four things to keep in order every year.',
            'body' => ['1. State annual report or yearly fee, if your state requires it.', '2. Registered agent renewal.', '3. Federal tax filings that apply to you, such as Form 5472 for foreign-owned single-member LLCs.', '4. Keep company records and your operating agreement current.',
                'Your dashboard keeps these dates and reminds you before they arrive.'],
        ],
    ],

    'countries' => ['Bangladesh', 'India', 'Pakistan', 'UAE', 'Saudi Arabia', 'Turkey', 'Nigeria', 'Egypt', 'Philippines', 'Indonesia', 'Brazil', 'United Kingdom', 'Germany', 'Canada', 'Australia', 'Vietnam'],

    'currencies' => [
        'USD' => ['$', 1.0], 'EUR' => ['€', 0.92], 'GBP' => ['£', 0.78], 'AED' => ['AED ', 3.67], 'INR' => ['₹', 84.0], 'BDT' => ['৳', 120.0], 'PKR' => ['PKR ', 280.0], 'SAR' => ['SAR ', 3.75],
    ],
];
