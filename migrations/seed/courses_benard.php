<?php
/**
 * Seed content — courses taught by Benard (AI engineering, web apps).
 * Lesson bodies use the safe_html() tag whitelist.
 */

declare(strict_types=1);

return [

// =====================================================================
[
    'slug' => 'full-stack-web-development-php-mysql',
    'title' => 'Full-Stack Web Development with PHP & MySQL',
    'subtitle' => 'Build, secure and ship a real business web application — from the first table to a live deployment.',
    'instructor' => 'benard', 'category' => 'web-development', 'level' => 'beginner',
    'weeks' => 12, 'hours' => 8, 'pricing' => 'one_off', 'price' => 850000, 'early' => 720000, 'instalments' => 2,
    'every' => 8, 'seats' => 24, 'motif' => 'stack', 'featured' => 1, 'order' => 1,
    'tools' => 'PHP 8.4, MySQL 8, HTML, CSS, JavaScript, Git',
    'summary' => 'A twelve-week, project-led course that takes you from HTML forms to a deployed, secure PHP and MySQL application — the same stack that runs most business systems in Uganda.',
    'description' => '<p>Most web development courses teach syntax. This one teaches you to ship. Over twelve weeks you build one application end to end — an inventory and sales system for a Kampala hardware shop — and every lesson adds a piece you would need on a real job: a relational schema, authentication, forms that cannot be abused, reports, and a deployment on ordinary shared hosting.</p><p>You write modern PHP 8.4 with strict types, talk to MySQL through prepared statements only, and learn the security habits that separate a hobby site from one a business can trust with its money. Weekly studio sessions with Benard cover the week\'s hardest problem live, and every assignment is reviewed by a person, not a script.</p>',
    'outcomes' => [
        'Design a normalised MySQL schema for a real business process',
        'Write modern, strictly typed PHP 8.4 without a framework',
        'Build sign-in, roles and sessions that resist common attacks',
        'Validate input and escape output so XSS and SQL injection have nowhere to go',
        'Produce reports and CSV exports that an accountant will actually use',
        'Deploy to shared hosting with Git, environment config and backups',
    ],
    'requirements' => [
        'A laptop (Windows, macOS or Linux) with at least 4 GB of RAM',
        'Comfort using a browser and installing software',
        'About eight hours a week; no prior programming experience required',
    ],
    'audience' => [
        'Beginners who want a job-ready first stack',
        'Office staff who maintain a spreadsheet that should be a system',
        'Self-taught developers who want to fill the security and database gaps',
    ],
    'capstone' => 'Deliver a working, deployed business application for a real or realistic Ugandan organisation — a clinic appointment book, a SACCO savings ledger or a school fees tracker — with authentication, at least four related tables, one report and a short handover note.',
    'live' => ['day' => 2, 'time' => '18:30', 'minutes' => 90],
    'modules' => [
        ['title' => 'The web, honestly explained', 'summary' => 'Requests, responses, HTML that means something, and the tools you will use every day.', 'items' => [
            ['lesson', 'How a page actually reaches a phone in Mbarara', 18, true, '<p>Before writing any code it pays to know what happens between a tap and a rendered page. A browser resolves a domain name to an address, opens a connection, sends an <strong>HTTP request</strong> and waits for a <strong>response</strong>: a status code, some headers and a body. Everything you build in this course is a program that receives requests and writes responses.</p><h3>Why this matters on Ugandan networks</h3><p>Many of your users will be on a 3G connection that drops in a taxi, on a low-cost Android phone with a small screen. Every extra request and every unnecessary megabyte is a real cost to them, in time and in data bundles. We will measure page weight from the first week and treat it as a feature.</p><ul><li>Open your browser\'s developer tools and watch the Network tab while loading any news site.</li><li>Note the number of requests, the total transferred size and the slowest file.</li><li>Keep these numbers: you will beat them with your own pages.</li></ul>'],
            ['lesson', 'Setting up your workstation', 25, false, '<p>You will work with the same set-up professionals use: a local web server, PHP 8.4, MySQL 8, a code editor and Git. On Windows we use WampServer; on macOS and Linux, the packaged PHP and MySQL builds. The studio session this week walks through installation live for anyone who gets stuck.</p><h3>Checklist</h3><ul><li>Install WampServer (or PHP and MySQL natively) and confirm <code>php -v</code> reports 8.4.</li><li>Install Visual Studio Code with the PHP Intelephense extension.</li><li>Install Git and set your name and email.</li><li>Create a folder called <code>shopkeeper</code> inside your web root and open <code>http://localhost/shopkeeper/</code>.</li></ul><p>If the page loads, your environment is ready. Commit the empty project with the message <em>"Start"</em> — your first commit of many.</p>'],
            ['lesson', 'HTML that machines and people can read', 30, false, '<p>Good HTML is not decoration; it is structure. Headings describe the outline of a page, lists group things that belong together, and forms describe the data you expect. Screen readers, search engines and your own CSS all depend on that structure being right.</p><h3>Build the shell of the shop</h3><p>Create <code>index.php</code> with a header, a navigation list, a main area containing a product table, and a footer. Use <code>&lt;table&gt;</code> only for tabular data, give every form field a <code>&lt;label&gt;</code>, and check the page with the browser\'s accessibility inspector.</p><blockquote>Rule of thumb: if you removed all CSS and the page still made sense, the HTML is doing its job.</blockquote>'],
            ['assignment', 'Shop front: a semantic, responsive product page', 'Build a single product listing page for the hardware shop with at least eight products in a table, a search form and a contact section. It must work at 360 px wide without horizontal scrolling and pass an accessibility check with no errors. Submit a link to your repository and a screenshot at phone width.', 'link,file', 9],
        ]],
        ['title' => 'Data first: MySQL and relational design', 'summary' => 'Model the business before you write the screens.', 'items' => [
            ['lesson', 'Tables, keys and the questions a business asks', 30, false, '<p>A database is a set of answers waiting for questions. The shop owner will ask: <em>what sold this week, what is running low, who owes us money?</em> Your schema must make those questions cheap to answer.</p><h3>Entities first</h3><p>List the nouns: products, categories, suppliers, customers, sales, sale lines. Each becomes a table with a primary key. Relationships become foreign keys: a sale line belongs to a sale and to a product.</p><pre><code>CREATE TABLE products (\n  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n  name VARCHAR(160) NOT NULL,\n  unit_price_ugx INT UNSIGNED NOT NULL,\n  stock_qty INT NOT NULL DEFAULT 0\n);</code></pre><p>Store money as whole shillings in an integer column. Floating-point numbers and money do not mix.</p>'],
            ['lesson', 'Normalisation without the jargon', 25, false, '<p>Normalisation means storing each fact once. If a supplier\'s phone number appears on every product row, changing it means changing fifty rows — and one will be missed. Move it to a suppliers table and reference it.</p><ul><li><strong>One fact, one place.</strong> Repeated columns become their own table.</li><li><strong>No lists in a cell.</strong> "Cement, nails, iron sheets" in one column is three rows in another table.</li><li><strong>Derived values are computed, not stored</strong> — unless you have measured a performance problem.</li></ul><p>Then index the columns you filter and join on. A foreign key without an index is a slow report waiting to happen.</p>'],
            ['lesson', 'Querying: joins, grouping and the weekly sales report', 35, false, '<p>The weekly sales report is a join and a group:</p><pre><code>SELECT p.name, SUM(l.qty) AS units, SUM(l.qty * l.unit_price_ugx) AS revenue\nFROM sale_lines l\nJOIN sales s   ON s.id = l.sale_id\nJOIN products p ON p.id = l.product_id\nWHERE s.sold_at &gt;= CURDATE() - INTERVAL 7 DAY\nGROUP BY p.id\nORDER BY revenue DESC;</code></pre><p>Read it from the inside out: which rows (<code>WHERE</code>), how they connect (<code>JOIN</code>), how they collapse (<code>GROUP BY</code>), and in what order you want them. Use <code>EXPLAIN</code> on every report query you write and make sure it uses your indexes.</p>'],
            ['assignment', 'Schema for the hardware shop', 'Design and create the full schema for products, categories, suppliers, customers, sales and sale lines, with foreign keys and indexes. Write three report queries: top ten products this month, items below reorder level, and customers with unpaid balances. Submit the SQL file and a short note explaining one design decision you made.', 'text,file', 20],
        ]],
        ['title' => 'Modern PHP and secure forms', 'summary' => 'Strict types, PDO, validation and escaping — the habits that keep you out of the news.', 'items' => [
            ['lesson', 'PHP 8.4 the modern way', 30, false, '<p>Every file you write starts with <code>declare(strict_types=1);</code>. Functions declare parameter and return types. Nullable parameters are written <code>?string</code> explicitly — PHP 8.4 deprecates the implicit form. These habits turn whole classes of bugs into immediate, readable errors.</p><pre><code>function format_ugx(int $amount): string\n{\n    return \'UGX \' . number_format($amount);\n}</code></pre><p>We also use enums for fixed sets of values (a sale is <em>paid</em>, <em>partial</em> or <em>credit</em>) and readonly properties for data that should never change after creation.</p>'],
            ['lesson', 'Talking to MySQL safely with PDO', 30, false, '<p>There is exactly one acceptable way to put user input into SQL: a <strong>prepared statement</strong>. The query and the data travel separately, so input can never become code.</p><pre><code>$stmt = $pdo-&gt;prepare(\'SELECT * FROM products WHERE name LIKE ?\');\n$stmt-&gt;execute([\'%\' . $term . \'%\']);</code></pre><p>Configure PDO to throw exceptions, disable emulated prepares and use <code>utf8mb4</code> so Luganda names and emoji in customer notes are stored correctly.</p>'],
            ['lesson', 'Validation, escaping and CSRF', 35, false, '<p>Validate on the way in, escape on the way out. Validation asks <em>is this value acceptable?</em> — a quantity is a positive integer, a phone number looks like one. Escaping makes sure that whatever is stored is displayed as text, never run as HTML or JavaScript.</p><ul><li>Wrap every echoed value in an escaping helper built on <code>htmlspecialchars</code>.</li><li>Add a CSRF token to every form that changes data, and reject posts without it.</li><li>Redirect after a successful post so a refresh does not submit twice.</li></ul><p>We will attack each other\'s forms in the studio session. It is the fastest way to learn why these rules exist.</p>'],
            ['assignment', 'Record a sale', 'Build the sale entry screen: choose a customer, add several products with quantities, compute the total in UGX and save the sale and its lines in one transaction. Stock levels must update and the form must reject negative quantities, missing CSRF tokens and products that do not exist.', 'link,text', 34],
        ]],
        ['title' => 'Accounts, roles and sessions', 'summary' => 'Sign-in that holds up, and permissions that are checked every time.', 'items' => [
            ['lesson', 'Password storage and sign-in', 30, false, '<p>Passwords are never stored — only their hashes, produced by <code>password_hash()</code> and checked with <code>password_verify()</code>. Regenerate the session ID on sign-in, set cookies to <code>HttpOnly</code> and <code>SameSite=Lax</code>, and mark them <code>Secure</code> under HTTPS.</p><p>Throttle repeated failures per account and per address, and give the same message whether the email exists or not.</p>'],
            ['lesson', 'Authorisation: checking ownership on every request', 25, false, '<p>Authentication tells you <em>who</em> someone is. Authorisation decides <em>what they may touch</em>. The most common real-world bug is changing <code>?sale=41</code> to <code>?sale=42</code> and seeing someone else\'s data. Every query that loads a record on behalf of a user must include the ownership condition.</p><pre><code>SELECT * FROM sales WHERE id = ? AND branch_id = ?</code></pre>'],
            ['lesson', 'Audit trails people trust', 20, false, '<p>When money is involved, someone will eventually ask who changed what. Record significant actions — voided sales, price changes, role changes — in an append-only audit table with the actor, the time and the before/after values. Show it to managers; it changes behaviour.</p>'],
            ['assignment', 'Roles for the shop', 'Add cashier and manager roles. Cashiers record sales; only managers change prices, void sales and see the audit log. Demonstrate, with screenshots, that a cashier cannot reach a manager page by typing its address.', 'link,file', 55],
        ]],
        ['title' => 'Reports, exports and the front end', 'summary' => 'Make the data useful and the interface pleasant on a phone.', 'items' => [
            ['lesson', 'Dashboards that answer one question each', 25, false, '<p>A dashboard is a set of answers. Pick the four questions the owner asks every morning and give each a number, a comparison and a direction. Resist adding a chart because you can.</p>'],
            ['lesson', 'CSV exports and printable receipts', 25, false, '<p>Accountants live in spreadsheets. Stream CSV with the correct headers, UTF-8 BOM for Excel, and dates in ISO format. Printable receipts use a print stylesheet: no navigation, monospace totals, and the shop\'s TIN at the bottom.</p>'],
            ['lesson', 'Progressive enhancement with a little JavaScript', 30, false, '<p>Build every screen to work with plain form posts first, then add JavaScript where it removes friction: live totals on the sale screen, a product search that filters as you type. If the script fails on a slow connection, the page still works.</p>'],
        ]],
        ['title' => 'Ship it', 'summary' => 'Deployment, backups and your capstone.', 'items' => [
            ['lesson', 'Deploying to shared hosting', 30, false, '<p>Most Ugandan businesses host on cPanel. Push with Git or upload a release archive, keep credentials in a config file outside version control, point the document root correctly, and turn off error display in production. Set up HTTPS — it is free.</p>'],
            ['lesson', 'Backups, monitoring and handover', 20, false, '<p>A system without a tested backup is a system you will lose. Schedule a nightly database dump, copy it off the server, and restore it once to prove it works. Write a one-page handover: how to sign in, how to add a user, who to call.</p>'],
            ['assignment', 'Capstone: a deployed business application', 'Deliver a working, deployed application for a real or realistic Ugandan organisation (for example a clinic appointment book, a SACCO savings ledger or a school fees tracker). Requirements: authentication with at least two roles, four or more related tables, one report with an export, and a one-page handover note. Submit the live link, the repository and the handover note.', 'link,file,text', 82, true],
        ]],
    ],
],

// =====================================================================
[
    'slug' => 'applied-machine-learning-python',
    'title' => 'Applied Machine Learning with Python',
    'subtitle' => 'Turn messy operational data into models that make better decisions — and know when not to use one.',
    'instructor' => 'benard', 'category' => 'ai-data', 'level' => 'intermediate',
    'weeks' => 10, 'hours' => 7, 'pricing' => 'one_off', 'price' => 950000, 'early' => 820000, 'instalments' => 2,
    'every' => 10, 'seats' => 20, 'motif' => 'neural', 'featured' => 0, 'order' => 3,
    'tools' => 'Python, pandas, scikit-learn, Jupyter, matplotlib',
    'summary' => 'A practical machine learning course built on local datasets — crop yields, mobile money transactions, clinic attendance — that teaches the full workflow from cleaning to a model someone actually uses.',
    'description' => '<p>Machine learning is mostly data work. This course spends its time where real projects spend theirs: understanding a dataset, cleaning it, choosing a sensible baseline, and evaluating honestly. You will train regression and classification models with scikit-learn, learn why accuracy is often the wrong number, and finish by packaging a model behind a simple API.</p><p>Datasets are drawn from the kinds of problems Gravensoft works on: forecasting maize yield from rainfall, flagging unusual mobile money transactions, and predicting missed clinic appointments so staff can call ahead.</p>',
    'outcomes' => [
        'Clean, explore and visualise a real dataset with pandas',
        'Choose between regression, classification and no model at all',
        'Build reproducible pipelines with scikit-learn',
        'Evaluate with the right metric and avoid data leakage',
        'Explain a model\'s behaviour to a non-technical manager',
        'Serve a trained model behind a small HTTP API',
    ],
    'requirements' => ['Basic Python (variables, loops, functions)', 'Secondary-school mathematics', 'A laptop that can run Jupyter'],
    'audience' => ['Developers moving into data work', 'Analysts who have outgrown spreadsheets', 'Graduates preparing for data roles'],
    'capstone' => 'Frame, build and evaluate a model on a dataset relevant to a Ugandan organisation, then present it as a two-page decision memo with a working prediction endpoint.',
    'live' => ['day' => 4, 'time' => '18:30', 'minutes' => 90],
    'modules' => [
        ['title' => 'Framing problems and reading data', 'summary' => 'Most failed models were the wrong question, asked of the wrong data.', 'items' => [
            ['lesson', 'Is this a machine learning problem?', 20, true, '<p>Start with the decision, not the algorithm. Who will act on the prediction, how often, and what does a wrong answer cost? If a simple rule gets you 90% of the value, ship the rule.</p><ul><li><strong>Prediction target:</strong> what exactly are we predicting, and when is it known?</li><li><strong>Action:</strong> what changes because of the prediction?</li><li><strong>Baseline:</strong> what does today\'s process achieve without a model?</li></ul>'],
            ['lesson', 'pandas for exploration', 40, false, '<p>Load the clinic attendance dataset and answer five questions before any modelling: how many rows, which columns are missing, what the target distribution looks like, which features are categorical, and what time period is covered.</p><pre><code>df = pd.read_csv(\'attendance.csv\', parse_dates=[\'booked_at\', \'appointment_at\'])\ndf.info()\ndf[\'attended\'].value_counts(normalize=True)</code></pre>'],
            ['lesson', 'Cleaning: dates, duplicates and missing values', 35, false, '<p>Real data arrives with phone numbers typed four ways, dates in mixed formats and duplicate records from offline sync. Fix types first, then remove duplicates, then decide per column how to treat missing values — and record every decision in the notebook.</p>'],
            ['assignment', 'Exploratory report', 'Produce a notebook that explores the clinic attendance dataset: data quality issues found and fixed, three charts that reveal something useful, and a one-paragraph recommendation on whether a model is worth building.', 'file,link', 13],
        ]],
        ['title' => 'Regression and classification', 'summary' => 'Two workhorses, done properly.', 'items' => [
            ['lesson', 'Baselines and linear regression', 35, false, '<p>Predict maize yield per acre from rainfall, fertiliser use and planting date. Begin with the dumbest baseline — the average yield — and only accept a model that clearly beats it on data it has not seen.</p>'],
            ['lesson', 'Classification with logistic regression and trees', 40, false, '<p>Predict whether a patient will miss an appointment. Compare logistic regression with a gradient-boosted tree. The tree will usually score higher; the question is whether the gain is worth the loss of simplicity.</p>'],
            ['lesson', 'Pipelines and feature engineering', 35, false, '<p>Wrap preprocessing and the model into one scikit-learn <code>Pipeline</code> so the exact same steps run in training and in production. Engineer features from domain knowledge: days between booking and appointment, distance band, previous no-shows.</p>'],
            ['assignment', 'Yield model', 'Train and compare at least two regression models for maize yield using a pipeline. Report MAE against the baseline and explain which features matter most.', 'file,link', 34],
        ]],
        ['title' => 'Evaluation you can defend', 'summary' => 'Metrics, leakage and fairness.', 'items' => [
            ['lesson', 'Choosing the right metric', 30, false, '<p>For rare events such as fraudulent transactions, accuracy is meaningless: a model that never flags anything is 99.8% accurate. Use precision, recall and the cost of each kind of error to choose a threshold.</p>'],
            ['lesson', 'Leakage and time-based validation', 30, false, '<p>If a feature would not be known at prediction time, it must not be in training. Split by time, not at random, when the future is what you are predicting.</p>'],
            ['lesson', 'Explaining models to managers', 25, false, '<p>Use permutation importance and a handful of worked examples. Show what the model gets wrong, not only what it gets right. Trust grows from honesty about limits.</p>'],
        ]],
        ['title' => 'From notebook to service', 'summary' => 'Package, serve and monitor.', 'items' => [
            ['lesson', 'Saving models and serving predictions', 35, false, '<p>Persist the fitted pipeline with joblib, load it in a small FastAPI service, and validate input with typed request models. Return the prediction and the model version.</p>'],
            ['lesson', 'Monitoring drift', 20, false, '<p>Data changes: new branches open, seasons shift. Log inputs and predictions, compare feature distributions monthly and schedule retraining before performance quietly decays.</p>'],
            ['assignment', 'Capstone: a model with a decision memo', 'Frame, build and evaluate a model on a dataset relevant to a Ugandan organisation (yours or one provided). Deliver the notebook, a working prediction endpoint and a two-page decision memo for a manager covering the problem, results, risks and a recommendation.', 'file,link,text', 68, true],
        ]],
    ],
],

// =====================================================================
[
    'slug' => 'ai-engineering-llm-applications',
    'title' => 'AI Engineering: Building LLM-Powered Applications',
    'subtitle' => 'Retrieval, tools, evaluation and cost control — the engineering that turns a chatbot demo into a product.',
    'instructor' => 'benard', 'category' => 'ai-data', 'level' => 'advanced',
    'weeks' => 8, 'hours' => 8, 'pricing' => 'one_off', 'price' => 1200000, 'early' => 1050000, 'instalments' => 2,
    'every' => 8, 'seats' => 18, 'motif' => 'prompt', 'featured' => 1, 'order' => 2,
    'tools' => 'Python, PHP, LLM APIs, embeddings, vector search, evals',
    'summary' => 'An engineering course for developers who want to build reliable applications on large language models: retrieval over your own documents, tool use, structured output, evaluation and cost control.',
    'description' => '<p>Anyone can get a language model to say something impressive once. Building a system that answers correctly every day, over your organisation\'s own documents, within a budget, is engineering. This course covers that engineering.</p><p>You will build a document assistant for a Ugandan organisation — answering questions over policies, price lists or procedures in English and Luganda-mixed queries — with retrieval, citations, tool calls, guardrails and an evaluation suite that tells you when a change made things worse.</p>',
    'outcomes' => [
        'Design prompts and structured outputs that behave predictably',
        'Build retrieval-augmented generation with citations',
        'Give models tools safely and handle their failures',
        'Write evaluation suites and track quality over time',
        'Control latency and cost for real usage',
        'Ship with guardrails, logging and human review where it matters',
    ],
    'requirements' => ['Comfortable building web apps in Python or PHP', 'Familiar with HTTP APIs and JSON', 'An API key budget of about USD 10 for the course'],
    'audience' => ['Working developers', 'Technical founders', 'Data engineers moving into AI products'],
    'capstone' => 'Ship an LLM-powered assistant over a real document set with retrieval, citations, at least one tool, an evaluation suite of 30+ cases and a cost report.',
    'live' => ['day' => 3, 'time' => '19:00', 'minutes' => 90],
    'modules' => [
        ['title' => 'Models, prompts and structure', 'summary' => 'What the model is good at, and how to ask.', 'items' => [
            ['lesson', 'How language models actually behave', 25, true, '<p>A language model predicts likely continuations. That explains both its strengths — fluent summaries, flexible extraction — and its failures: confident invention when the answer is not in context. Engineering means arranging context so the likely continuation is the correct one.</p>'],
            ['lesson', 'Prompt design as interface design', 30, false, '<p>Treat a prompt as an API contract: role, task, constraints, examples, output format. Version prompts in code, never edit them live, and keep a changelog alongside your evaluation results.</p>'],
            ['lesson', 'Structured output and validation', 30, false, '<p>Ask for JSON that matches a schema, then validate it. When validation fails, retry with the error message once, then fall back gracefully. Never pass unvalidated model output to a database or a shell.</p>'],
            ['assignment', 'Extraction service', 'Build an endpoint that extracts structured fields (supplier, date, items, total in UGX) from pasted invoice text. Validate against a schema and handle failures. Include ten test invoices and your results.', 'link,file', 13],
        ]],
        ['title' => 'Retrieval over your own documents', 'summary' => 'Answers grounded in sources, with citations.', 'items' => [
            ['lesson', 'Chunking and embeddings', 35, false, '<p>Split documents along their structure — sections, headings, table rows — not every 500 characters. Store each chunk with its source and position so you can cite it. Embed chunks and queries with the same model.</p>'],
            ['lesson', 'Search, rerank and assemble context', 35, false, '<p>Combine keyword and vector search: product codes and names need exact matching, questions need semantic matching. Rerank the top results and pass only what fits the budget, with source labels the model must cite.</p>'],
            ['lesson', 'Saying "I don\'t know"', 20, false, '<p>A good assistant declines when the sources do not contain the answer. Test this deliberately with questions your documents cannot answer, and reward refusals in your evaluations.</p>'],
            ['assignment', 'Policy assistant with citations', 'Build retrieval over a provided HR policy set. Every answer must cite the sections it used, and questions outside the documents must be declined. Submit the repo and a transcript of 15 test questions.', 'link,file', 34],
        ]],
        ['title' => 'Tools and agents, carefully', 'summary' => 'Letting models act — with limits.', 'items' => [
            ['lesson', 'Tool calling patterns', 30, false, '<p>Expose narrow, well-described tools: <code>check_stock(product_code)</code>, not <code>run_sql(query)</code>. Validate every argument server-side and treat tool output as untrusted data.</p>'],
            ['lesson', 'Guardrails and human review', 25, false, '<p>Decide which actions a model may take alone, which need confirmation, and which it may never take. Money movements and messages to customers always pass a human.</p>'],
            ['lesson', 'Latency and cost budgets', 25, false, '<p>Measure tokens per request, cache stable context, use smaller models for routing and classification, and set per-user limits before launch rather than after the first bill.</p>'],
        ]],
        ['title' => 'Evaluation and shipping', 'summary' => 'Know when you made it better.', 'items' => [
            ['lesson', 'Building an evaluation suite', 35, false, '<p>Collect real questions, write expected properties for each answer (cites section 4.2; mentions the 30-day limit; declines), and run the suite on every change. A spreadsheet of results is enough to start.</p>'],
            ['lesson', 'Logging, feedback and iteration', 20, false, '<p>Log prompts, retrieved sources, outputs and user feedback with care for privacy. Review a sample weekly; the failures you find become new evaluation cases.</p>'],
            ['assignment', 'Capstone: a production-ready assistant', 'Ship an assistant over a real document set with retrieval and citations, at least one validated tool, an evaluation suite of 30 or more cases with results, and a one-page cost and latency report.', 'link,file,text', 54, true],
        ]],
    ],
],

// =====================================================================
[
    'slug' => 'ai-for-business-teams',
    'title' => 'AI for Business Teams: A Practical Introduction',
    'subtitle' => 'A free two-week course for managers and staff who want to use AI tools well — and know where they fail.',
    'instructor' => 'benard', 'category' => 'ai-data', 'level' => 'beginner',
    'weeks' => 2, 'hours' => 3, 'pricing' => 'free', 'price' => 0, 'early' => null, 'instalments' => 1,
    'every' => 4, 'seats' => 60, 'motif' => 'spark', 'featured' => 0, 'order' => 6,
    'tools' => 'AI assistants, spreadsheets, documents',
    'summary' => 'Two weeks, no code. Learn what today\'s AI tools do well, where they invent things, and how to fold them into everyday work — reports, customer replies, data clean-up — without leaking sensitive information.',
    'description' => '<p>This free course is for people who run things: finance officers, operations leads, school administrators, NGO programme staff. In two weeks you learn to use AI assistants for drafting, summarising and analysing, to check their output, and to set sensible rules for your team.</p>',
    'outcomes' => ['Write clear instructions that get useful drafts', 'Check AI output for invented facts', 'Use AI to summarise and analyse spreadsheets', 'Set data-protection rules for your team'],
    'requirements' => ['No technical background needed', 'Access to any AI assistant'],
    'audience' => ['Managers and team leads', 'Administrators and officers', 'Anyone curious and cautious about AI'],
    'capstone' => 'Write a one-page AI use policy for your team, with three approved uses, three forbidden ones and a checking routine.',
    'live' => ['day' => 4, 'time' => '13:00', 'minutes' => 60],
    'modules' => [
        ['title' => 'Using AI well', 'summary' => 'Drafting, summarising and checking.', 'items' => [
            ['lesson', 'What AI assistants are good and bad at', 15, true, '<p>AI assistants are excellent at first drafts, rewording, summarising long documents and spotting patterns in tables. They are poor at facts they were not given, recent events, arithmetic over many rows and anything requiring your organisation\'s private context unless you supply it.</p>'],
            ['lesson', 'Instructions that work', 20, false, '<p>Give the role, the task, the audience, the constraints and an example. "Draft a polite reply to a parent asking about the fees balance, under 120 words, in the tone of our letter below" beats "write a reply".</p>'],
            ['lesson', 'Checking output before it leaves your desk', 15, false, '<p>Every figure, name and date in AI output is checked against the source. Ask the assistant to list its assumptions; ask it what it is unsure about. Treat the result as a capable intern\'s draft.</p>'],
        ]],
        ['title' => 'Rules for your team', 'summary' => 'Privacy, policy and habits.', 'items' => [
            ['lesson', 'Data protection and the Uganda Data Protection and Privacy Act', 20, false, '<p>Personal data of customers, patients or students should not be pasted into consumer AI tools. Learn to anonymise, to use approved enterprise tools, and what the Act requires of your organisation.</p>'],
            ['lesson', 'Spreadsheets and analysis with AI', 20, false, '<p>Ask for formulas rather than answers, so you can verify them. Use AI to explain a pivot table, clean inconsistent district names, or suggest charts — then check the totals yourself.</p>'],
            ['assignment', 'Capstone: an AI use policy for your team', 'Write a one-page policy for your team listing three approved uses of AI tools, three forbidden uses, how output is checked, and who to ask when unsure.', 'text,file', 12, true],
        ]],
    ],
],

];
