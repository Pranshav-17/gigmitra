#!/usr/bin/env python3
"""
Generates a large, realistic, self-consistent demo dataset and writes it INTO schema.sql
(between the BEGIN/END GENERATED DATA markers). Safe to re-run: it replaces its own block.
Run from the project folder:   python3 tools/generate_seed.py
"""
import random, re, datetime as dt, sys, os

rng = random.Random(2026)
NOW = dt.datetime(2026, 10, 21, 9, 0, 0)
HASH = '$2y$10$h.BCZhBeGNIohiCLqCrIkOfzoYvp/UjFgr6B9F2gbJGoPfCsvEfcW'   # password: pass123
N_NEW_PROVIDERS, N_NEW_CUSTOMERS = 55, 195
TARGET_GIGS, TARGET_SERVICES, N_ORDERS = 300, 150, 800
BEGIN, END = "-- BEGIN GENERATED DATA", "-- END GENERATED DATA"

def q(v):
    if v is None: return "NULL"
    if isinstance(v, (int, float)): return str(v)
    if isinstance(v, dt.datetime): return "'" + v.strftime("%Y-%m-%d %H:%M:%S") + "'"
    return "'" + str(v).replace("\\", "").replace("'", "''") + "'"
def rand_dt(a, b):
    return a + dt.timedelta(seconds=rng.randint(0, max(1, int((b - a).total_seconds()))))
def day_time(d):  # put a random working-hours time on a date
    return d.replace(hour=rng.randint(8, 21), minute=rng.choice([0, 5, 10, 15, 20, 30, 40, 45, 50]), second=0, microsecond=0)

# ----------------------------------------------------------------- reference data
FIRST = ("Aarya Aditi Aditya Akash Ananya Anjali Ankit Anushka Arnav Ayesha Bhavna Chirag Deepak Devansh Dhruv Disha Esha Farhan Gauri Harsh Heena Hiral Ishaan Isha Jay Jhanvi Kajal Karan Kavya Kunal Krish Lavanya Mahir Manav Mansi Mehul Mihir Mitali Naman Nandini Nikhil Nisha Om Palak Parth Pooja Pranav Prisha Rahul Raj Ritika Riddhi Rutvi Sahil Saloni Samir Sanjay Sara Shreya Shivam Siddharth Simran Smit Tanvi Tejas Trisha Utkarsh Vaishnavi Varun Vedant Vidhi Yash Zoya Zeel Mohit Naina Pritesh Komal Jignesh Bhargav Darshan Falguni Hetal Jinal Kinjal Nirav Payal Rushi Sejal Urvi Vishal").split()
LAST = ("Shah Patel Mehta Desai Joshi Trivedi Pandya Vyas Bhatt Parmar Solanki Chauhan Rathod Thakkar Modi Gandhi Sharma Verma Gupta Agarwal Singh Yadav Khan Ansari Sheikh Qureshi Nair Iyer Menon Pillai Reddy Naidu Rao Kulkarni Deshmukh Patil Jadhav Kapoor Malhotra Bansal Chatterjee Banerjee Das Ghosh Sen Kaur Gill Jain Doshi Amin Dave").split()
CITIES = [("Ahmedabad", 22), ("Surat", 14), ("Vadodara", 9), ("Rajkot", 6), ("Gandhinagar", 3), ("Mumbai", 9), ("Pune", 7),
          ("Delhi", 6), ("Bengaluru", 6), ("Hyderabad", 4), ("Jaipur", 4), ("Chennai", 3), ("Kolkata", 3), ("Indore", 2), ("Lucknow", 2)]
LANG_BY_CITY = {"Ahmedabad": "Gujarati", "Surat": "Gujarati", "Vadodara": "Gujarati", "Rajkot": "Gujarati", "Gandhinagar": "Gujarati",
                "Mumbai": "Marathi", "Pune": "Marathi", "Bengaluru": "Kannada", "Hyderabad": "Telugu", "Chennai": "Tamil", "Kolkata": "Bengali"}
CAT_NAME = {1: "Design", 2: "Writing", 3: "Web Development", 4: "Video Editing", 5: "Tutoring", 6: "Home Cleaning",
            7: "AC & Appliance Repair", 8: "Salon at Home", 9: "Plumbing & Electrical", 10: "Event Help"}

GIG_T = {  # (title, description, price, delivery days)
1: [("I will design a professional business logo", "Original vector logo with three concepts, two revision rounds and all source files.", 1200, 3),
    ("Instagram post and story templates (set of 12)", "Twelve matching templates in your brand colours, editable in Canva.", 1800, 4),
    ("YouTube thumbnail design (pack of 5)", "Eye-catching thumbnails sized 1280x720 with a quick turnaround.", 700, 2),
    ("Brochure and flyer design for your business", "Print-ready A4 flyer or tri-fold brochure with free text corrections.", 1500, 3),
    ("Visiting card and letterhead design", "Matching stationery set delivered as print-ready PDF.", 600, 2),
    ("Wedding invitation card (digital and print ready)", "Elegant e-invite plus a print file, with up to three revisions.", 900, 3),
    ("Product packaging label design", "Label artwork with dieline, barcode space and print guidance.", 2200, 5),
    ("Event poster and banner design", "Bold poster and social banner for your event, sized for print and web.", 800, 2),
    ("Social media branding kit with colours and fonts", "Logo, colour palette, font pairing and profile images for all platforms.", 3500, 6),
    ("Resume and LinkedIn banner design", "Clean one-page resume layout and a matching LinkedIn banner.", 500, 2)],
2: [("Blog article writing (1000 words, SEO friendly)", "Researched, original article with headings and keywords you choose.", 600, 2),
    ("Website content for up to 5 pages", "Clear, friendly copy for your home, about, services and contact pages.", 2500, 5),
    ("Product description writing (10 products)", "Short benefit-led descriptions for your online store.", 800, 3),
    ("Resume and cover letter writing", "ATS-friendly resume and a tailored cover letter.", 700, 2),
    ("Hindi to English translation (per 1000 words)", "Accurate translation that keeps the tone of the original.", 500, 2),
    ("English to Gujarati translation (per 1000 words)", "Natural-sounding Gujarati translation, proofread twice.", 450, 2),
    ("Social media captions for one month", "Thirty captions with hashtags, written in your brand voice.", 1200, 4),
    ("Proofreading and editing of your document", "Grammar, spelling and clarity fixes with tracked changes.", 400, 2),
    ("Script writing for a short video", "Hook, story and call-to-action for a 60 to 90 second video.", 900, 3),
    ("Technical documentation and user manual writing", "Step-by-step manuals and README files that non-technical users can follow.", 1500, 5)],
3: [("Responsive business website using HTML, CSS and JavaScript", "Up to five pages, mobile friendly, with a working contact form.", 5000, 7),
    ("PHP and MySQL web application development", "Custom login, dashboard and CRUD pages built on PHP and MySQL.", 8000, 10),
    ("WordPress website setup and customisation", "Theme setup, plugins, speed tuning and basic SEO.", 3500, 5),
    ("Fix bugs in your PHP or JavaScript project", "I find the cause, fix it and explain what went wrong.", 800, 2),
    ("Landing page design and development", "One fast, conversion-focused landing page with analytics.", 2500, 4),
    ("Online store with cart and checkout (PHP and MySQL)", "Product pages, cart, orders and an admin panel for your shop.", 9500, 12),
    ("Convert your Figma design to HTML and CSS", "Pixel-accurate, responsive build from your Figma file.", 2200, 4),
    ("Portfolio website for students and freelancers", "A neat personal site to show your projects and contact details.", 1800, 4),
    ("Database design and SQL queries help", "ER diagram, normalised tables and tested SQL for your project.", 1000, 3),
    ("Make your website mobile friendly", "I fix layout and speed problems on phones and tablets.", 1500, 3)],
4: [("YouTube video editing (up to 10 minutes)", "Cuts, transitions, music and basic colour correction.", 1200, 3),
    ("Instagram reels editing (pack of 5)", "Trendy vertical edits with captions and sound sync.", 1500, 3),
    ("Wedding highlight video editing", "A 4 to 6 minute cinematic highlight from your raw footage.", 4500, 6),
    ("Add captions and subtitles to your video", "Accurate Hindi or English subtitles burned in or as an SRT file.", 600, 2),
    ("Intro and outro animation for your channel", "A short branded animation that fits your logo and colours.", 900, 3),
    ("Corporate promo video editing", "Polished promo with lower thirds, music and a clear call-to-action.", 3500, 5),
    ("Podcast video clip creation", "Short vertical clips with waveform and captions for social media.", 800, 2),
    ("Colour grading and video cleanup", "Consistent colours, stabilised shots and noise reduction.", 1000, 3),
    ("Product demo video editing", "Clean demo edit with zooms and callouts that highlight features.", 2000, 4),
    ("Short film trailer editing", "A gripping 60 to 90 second trailer with sound design.", 2800, 5)],
5: [("1-hour Python tutoring for beginners", "Live online class with exercises you can keep practising.", 500, 1),
    ("SQL and database basics class", "Learn SELECT, JOIN and design basics with real examples.", 450, 1),
    ("C and C++ programming doubt-clearing session", "Bring your questions and assignments; we solve them together.", 450, 1),
    ("BCA project guidance and viva preparation", "Project planning, documentation tips and mock viva questions.", 800, 2),
    ("Spoken English practice (4 sessions)", "Friendly conversation practice with feedback on pronunciation.", 1400, 7),
    ("Maths tuition for class 9 to 10 (per hour)", "Clear explanations and practice papers, in English or Hindi.", 400, 1),
    ("Excel and data analysis for beginners", "Formulas, pivot tables and charts explained step by step.", 600, 2),
    ("Java programming crash course (5 sessions)", "From variables to OOP, with a mini project at the end.", 2200, 7),
    ("Web development basics for students (HTML, CSS, JS)", "Build and publish your first website in a week.", 1800, 7),
    ("Communication skills and interview preparation", "Mock interviews, resume feedback and confidence building.", 700, 2)],
}
SVC_T = {  # (title, description, price, minutes, radius km)
6: [("Deep home cleaning (1BHK)", "Floors, kitchen, bathroom and windows cleaned with professional equipment.", 1199, 150, 15),
    ("Deep home cleaning (2BHK)", "Full deep clean of rooms, kitchen and bathrooms. We bring all supplies.", 1799, 210, 15),
    ("Deep home cleaning (3BHK)", "Thorough clean of a larger home by a team of three trained cleaners.", 2399, 270, 15),
    ("Kitchen deep clean", "Degreasing of tiles, slab, cabinets and appliances.", 899, 120, 15),
    ("Bathroom cleaning (per bathroom)", "Descaling, stain removal and disinfecting of fittings.", 399, 60, 15),
    ("Sofa and carpet shampooing", "Machine shampoo and vacuum with quick-dry finish.", 999, 120, 12),
    ("Move-in and move-out cleaning", "Empty-home cleaning so you can hand over or settle in stress free.", 2799, 300, 15),
    ("Water tank cleaning", "Manual scrubbing and disinfecting of overhead or underground tanks.", 799, 90, 12),
    ("Balcony and window cleaning", "Glass, grills and frames cleaned inside and out.", 599, 90, 12),
    ("Post-party cleanup", "Fast clean-up of floors, dishes and decorations after your event.", 1099, 150, 12)],
7: [("Split AC service (foam jet wash)", "Indoor and outdoor unit wash, filter clean and cooling check.", 599, 60, 20),
    ("Window AC service", "Coil cleaning, filter wash and drain check for window units.", 499, 50, 20),
    ("AC gas refill and leak check", "Leak detection, vacuuming and refill with pressure test.", 2199, 90, 20),
    ("AC installation (split)", "Wall mounting, piping and test run with a safety check.", 1499, 120, 20),
    ("Washing machine repair", "Diagnosis and repair of drum, drain and motor problems.", 499, 60, 18),
    ("Refrigerator repair and gas check", "Cooling, door seal and compressor checks with minor repairs.", 599, 75, 18),
    ("Microwave oven repair", "Fix heating, plate and panel faults. Parts charged extra.", 449, 45, 15),
    ("RO water purifier service", "Filter and membrane check, sanitising and TDS test.", 399, 45, 15),
    ("Geyser repair and service", "Thermostat, element and leakage checks for safe hot water.", 449, 45, 15),
    ("Kitchen chimney deep clean", "Dismantled, degreased and refitted with a noise check.", 699, 60, 15)],
8: [("Haircut for men at home", "Clean haircut with hygienic, sanitised tools.", 299, 30, 10),
    ("Women's haircut and styling", "Trim, layers or styling as you like, with a quick blow-dry.", 599, 45, 10),
    ("Facial and cleanup at home", "Skin-type based facial with a relaxing massage.", 899, 60, 10),
    ("Full-body waxing", "Rica or chocolate wax, disposable strips and aftercare cream.", 1299, 75, 10),
    ("Manicure and pedicure", "Soak, scrub, shaping and polish with premium products.", 799, 75, 10),
    ("Bridal makeup trial", "Look planning and a full trial with a photo for your reference.", 2999, 120, 15),
    ("Hair spa treatment", "Deep conditioning spa with scalp massage.", 999, 75, 10),
    ("Beard trim and grooming", "Shape-up, trim and neckline with a soothing finish.", 249, 25, 10),
    ("Threading and face waxing", "Quick, gentle hair removal with sanitised kits.", 349, 30, 10),
    ("Head massage and relaxation", "Oil massage for the head, neck and shoulders.", 499, 40, 10)],
9: [("Tap and leak repair", "Fix dripping taps, pipe joints and flush tank leaks.", 349, 45, 15),
    ("Ceiling fan installation", "Safe fitting with regulator wiring and balance check.", 299, 30, 15),
    ("Switchboard and wiring repair", "Replace switches and sockets, fix loose or sparking wires.", 399, 45, 15),
    ("Bathroom fittings installation", "Install taps, showers, basins and commodes neatly.", 899, 90, 15),
    ("Drain blockage cleaning", "Machine and manual clearing of kitchen and bathroom drains.", 599, 60, 15),
    ("Inverter and battery check", "Voltage, water level and connection check with a short report.", 449, 45, 15),
    ("Light and chandelier fitting", "Careful installation of lights, strips and chandeliers.", 499, 60, 15),
    ("MCB and fuse box repair", "Trip diagnosis and replacement of faulty MCBs.", 549, 60, 15),
    ("Water pump repair", "Motor, seal and pressure checks for pumps up to 1 HP.", 699, 75, 15),
    ("Full home electrical safety check", "Earthing, load and wiring inspection with a written summary.", 999, 120, 15)],
10: [("Birthday party decoration", "Balloon arches, backdrop and table setup for kids or adults.", 2499, 240, 12),
     ("Balloon decor for baby shower", "Soft-colour theme decor with a photo-ready backdrop.", 2999, 240, 12),
     ("Wedding hall helpers (team of 4)", "Reliable crew for setup, guest help and clean-up.", 3500, 480, 25),
     ("Catering assistants and servers (team of 5)", "Trained, uniformed staff for house parties and small functions.", 3000, 360, 20),
     ("Mehendi artist for events", "Bridal and guest mehendi with natural cones.", 1500, 120, 15),
     ("DJ and sound system setup", "Speakers, mic and lights with an experienced DJ.", 4500, 300, 20),
     ("Photographer for small events", "Candid and group photos with 100 edited pictures in two days.", 3999, 240, 20),
     ("Haldi and mehendi function decoration", "Bright, traditional decor with marigold and fabric work.", 3499, 240, 15),
     ("Stage and mandap decoration", "Complete stage design with lighting and floral work.", 6999, 420, 20),
     ("Event cleanup crew", "Quick team to clear waste and restore the venue.", 1799, 180, 15)],
}
HEADLINES = {1: "Graphic and brand designer", 2: "Content writer and translator", 3: "Web developer", 4: "Video editor and motion designer", 5: "Tutor and mentor",
             6: "Professional home cleaning expert", 7: "Appliance and AC technician", 8: "At-home beauty and grooming professional",
             9: "Licensed plumber and electrician", 10: "Event helper and decorator"}
SKILLS = {1: "Logo design,Branding,Photoshop,Illustrator,Canva,Social media creatives,Print design".split(","),
          2: "SEO writing,Copywriting,Translation,Proofreading,Scriptwriting,Blogging,Technical writing".split(","),
          3: "PHP,MySQL,JavaScript,HTML/CSS,WordPress,Bootstrap,Python,Laravel".split(","),
          4: "Premiere Pro,DaVinci Resolve,After Effects,Reels editing,Colour grading,Captions,Sound design".split(","),
          5: "Python,SQL,Java,C/C++,Spoken English,Maths,Excel,Project guidance".split(","),
          6: "Deep cleaning,Kitchen cleaning,Sofa shampooing,Bathroom cleaning,Sanitising,Move-in cleaning".split(","),
          7: "Split AC,Gas refilling,Washing machine,Refrigerator,RO service,Geyser repair,Installation".split(","),
          8: "Haircut,Facial,Waxing,Manicure,Bridal makeup,Hair spa,Threading".split(","),
          9: "Wiring,Plumbing,Fan fitting,MCB repair,Leak repair,Inverter care,Fixtures".split(","),
          10: "Decoration,Balloon decor,Catering staff,Mehendi,Sound setup,Stage decor,Photography".split(",")}
ROLE_T = {1: ["Junior Graphic Designer", "Brand Designer", "Creative Associate"], 2: ["Content Writer", "Copy Editor", "Translator"],
          3: ["Web Developer", "PHP Developer", "Frontend Developer"], 4: ["Video Editor", "Motion Graphics Artist", "Post-production Assistant"],
          5: ["Tutor", "Teaching Assistant", "Programming Mentor"], 6: ["Cleaning Supervisor", "Housekeeping Executive", "Cleaning Technician"],
          7: ["AC Technician", "Appliance Repair Technician", "Service Engineer"], 8: ["Beauty Therapist", "Hair Stylist", "Makeup Artist"],
          9: ["Electrician", "Plumber", "Maintenance Technician"], 10: ["Event Executive", "Decor Assistant", "Banquet Coordinator"]}
ORGS_D = ["PixelCraft Studio", "BrightIdeas Media", "NextWave Infotech", "Bluebird Digital", "Orange Tree Creatives", "ScribbleHub", "CodeNest Solutions", "FrameWorks Productions", "LearnLoop Academy", "Mintleaf Technologies", "Urban Pixel", "Self-employed freelancer"]
ORGS_L = ["CleanNest Services", "CoolBreeze Care", "Glow Beauty Studio", "SparkFix Home Services", "Utsav Events", "Shree Ganesh Enterprises", "HomeCare Express", "Royal Salon and Spa", "FixIt Solutions", "Celebration Planners", "Self-employed"]
PORT_T = {1: ["Logo for {c}", "Brand kit for {c}", "Packaging for {c}", "Festival campaign for {c}"], 2: ["Blog series for {c}", "Website copy for {c}", "Product descriptions for {c}", "Translation project for {c}"],
          3: ["Website for {c}", "Booking system for {c}", "Online store for {c}", "Admin dashboard for {c}"], 4: ["Promo video for {c}", "Wedding film for {c}", "Reels series for {c}", "YouTube channel edit for {c}"],
          5: ["Python batch for {c}", "Exam-prep course for {c}", "Weekend coding class at {c}", "Mentoring programme at {c}"],
          6: ["Deep clean of an apartment in {c}", "Society clubhouse cleaning in {c}", "Office cleaning for {c}", "Move-out cleaning for {c}"],
          7: ["AC servicing drive in {c}", "Annual maintenance contract for {c}", "Appliance repair camp in {c}", "Installation of 20 ACs for {c}"],
          8: ["Bridal makeup for a wedding in {c}", "Salon camp at {c}", "Festival grooming day at {c}", "Pre-wedding makeovers in {c}"],
          9: ["Rewiring of a flat in {c}", "Plumbing refit for {c}", "Electrical safety audit for {c}", "Lighting setup for {c}"],
          10: ["Wedding decor for a family in {c}", "Birthday setup for {c}", "Corporate event staffing for {c}", "Sangeet night decor in {c}"]}
CLIENTS = ["a local bakery", "a fitness studio", "a boutique", "a tuition centre", "a cafe", "a travel agency", "a clinic", "a startup", "a housing society", "a school", "a gift shop", "a coaching class", "a family function", "a real-estate firm", "an NGO"]

OPEN = {5: ["Excellent work!", "Highly recommended.", "Absolutely loved it.", "Superb experience.", "Great from start to finish.", "Outstanding!"],
        4: ["Good work overall.", "Happy with the result.", "Pretty good.", "Solid job.", "Nice experience."],
        3: ["It was okay.", "Average experience.", "Decent, but could be better."],
        2: ["Not very satisfied.", "Disappointed.", "Below my expectations."],
        1: ["Very poor experience.", "Would not recommend.", "Really bad."]}
POS = {1: ["The design matched my brief and the revisions were quick.", "Clean, creative and delivered on time.", "Understood my brand immediately."],
       2: ["The writing was clear and needed almost no edits.", "Delivered before the deadline with good research.", "Great tone and no grammar mistakes."],
       3: ["The site works smoothly and looks great on my phone.", "Explained everything and fixed small issues without extra charge.", "Clean code and a responsive layout."],
       4: ["The edit was crisp with perfect music sync.", "Captions and cuts were exactly what I wanted.", "Fast turnaround and good communication."],
       5: ["Explained concepts patiently and used good examples.", "My doubts are finally clear after the session.", "Very helpful and well prepared."],
       6: ["The house looks spotless and the team was polite.", "Very thorough work, even the corners were clean.", "Arrived on time and used good equipment."],
       7: ["Cooling is much better and the technician explained the problem.", "Quick, neat repair at a fair price.", "Professional and on time."],
       8: ["Hygienic, gentle and exactly what I wanted.", "Very professional and punctual.", "Loved the result and the service at home was so convenient."],
       9: ["Fixed the problem quickly and cleaned up after.", "Knew exactly what the fault was.", "Honest pricing and neat work."],
       10: ["The decor looked beautiful and the setup was on time.", "The team was helpful and everything went smoothly.", "Guests loved it."]}
NEG = {1: ["The first draft missed my brief.", "Revisions took too long."], 2: ["Needed a lot of editing.", "Delivery was late."],
       3: ["Some features were not working at delivery.", "Communication was slow."], 4: ["The edit had sync issues.", "Needed several corrections."],
       5: ["The session felt rushed.", "Not enough practice material."], 6: ["Some areas were missed.", "The team arrived late."],
       7: ["The problem came back after a few days.", "The technician was late."], 8: ["Arrived much later than planned.", "Service was rushed."],
       9: ["The repair did not last.", "Had to call again for the same issue."], 10: ["Setup started late.", "Some items were missing."]}
CLOSE_POS = ["Will book again.", "Thank you!", "Five stars from me.", "", "", ""]
CLOSE_NEG = ["Hope this improves.", "", "", "Expected better."]
MSG_BUY_D = ["Hi, I have placed the order. Please confirm the details.", "Hello! Can you share a quick sample or outline first?", "Is it possible to deliver a little earlier?", "Thanks, looks good. One small change please.", "I have shared the files by link. Please check."]
MSG_SEL_D = ["Thanks for ordering! I have started working on it.", "Sure, I will send a draft by tomorrow.", "Done. Please have a look and tell me if anything needs changing.", "No problem, I will update it today.", "Happy to help. Let me know if you need more revisions."]
MSG_BUY_L = ["Hi, please confirm the time for the visit.", "Our building has no lift, please keep that in mind.", "Can you call me before arriving?", "Please bring the required parts if possible.", "The address is the same as in my profile."]
MSG_SEL_L = ["Confirmed. We will reach on time.", "Noted, we will come prepared.", "Will call you 30 minutes before arriving.", "Okay, we will carry the needed material.", "Thanks! On our way."]
NOTES_D = ["Please keep the style simple and modern.", "I will share my brand colours in chat.", "Need it before the weekend if possible.", "Match the reference I will send.", None, None, None]
NOTES_L = ["Please call before arriving.", "Parking is available inside the society.", "Please carry your own tools and supplies.", "Ring the bell twice.", None, None, None]
REPORT_TXT = {"no_show": {"gig": "The agreed delivery date passed and the provider stopped replying to my messages.", "service": "Nobody turned up at the booked time and I was not informed."},
              "poor_quality": {"gig": "The delivered work did not match the description of the gig and needs a full redo.", "service": "The work was done in a hurry and several things were left unfinished."},
              "rude_behavior": {"gig": "The user was rude in chat and used disrespectful language.", "service": "The person behaved rudely during the visit and argued about the price."},
              "fraud": {"gig": "Asked me to pay outside the platform and shared an unrelated file as the final work.", "service": "Asked for extra cash in hand beyond the listed price."},
              "other": {"gig": "Repeatedly changed the requirements after the order was accepted.", "service": "Kept changing the time and address at the last minute."}}
RES_NOTES = ["Spoke to both sides and issued a warning.", "Refund arranged and the provider was warned.", "Customer contacted and the issue was settled.", "Confirmed from chat history. A written warning was sent."]
DIS_NOTES = ["No evidence found. Chat history shows the work was delivered.", "Both parties agreed this was a misunderstanding.", "Report does not break any platform rules.", "Order was completed and reviewed positively."]

def wchoice(pairs): return rng.choices([p[0] for p in pairs], [p[1] for p in pairs])[0]
def clean_int(price):
    p = price * rng.uniform(0.85, 1.2)
    p = round(p / 50) * 50 if p >= 500 else round(p / 10) * 10
    p = max(p, 99)
    return p - 1 if (p >= 500 and rng.random() < 0.5) else int(p)
def commission(price): return int(price * 18 / 100 + 0.5)

# ----------------------------------------------------------------- existing (hand-written) base rows
users = []      # dicts
def add_user(**k): users.append(k); return k
# existing providers / customers (ids 1-11 are inserted by the base SQL); we only need them for relationships
EXIST_PROV = {2: dict(cat=[1, 4], city="Ahmedabad", created=dt.datetime(2026, 7, 10), q=4.7, pop=2.0),
              3: dict(cat=[3, 5], city="Ahmedabad", created=dt.datetime(2026, 7, 12), q=4.5, pop=2.0),
              4: dict(cat=[6, 10], city="Surat", created=dt.datetime(2026, 7, 15), q=4.4, pop=1.8),
              5: dict(cat=[7, 9], city="Ahmedabad", created=dt.datetime(2026, 7, 18), q=3.3, pop=1.5)}
EXIST_CUST = {7: ("Ahmedabad", dt.datetime(2026, 8, 2)), 8: ("Ahmedabad", dt.datetime(2026, 8, 5)), 9: ("Surat", dt.datetime(2026, 8, 9)), 10: ("Ahmedabad", dt.datetime(2026, 8, 20))}
EXIST_GIGS = [(1, 2, 1, "I will design a modern minimal logo", 999, 3, dt.datetime(2026, 7, 20)), (2, 2, 1, "Social media post pack (10 designs)", 1499, 4, dt.datetime(2026, 7, 22)),
              (3, 3, 3, "I will build a responsive business website", 4999, 7, dt.datetime(2026, 7, 25)), (4, 3, 3, "Fix bugs in your PHP / MySQL project", 799, 2, dt.datetime(2026, 7, 26)),
              (5, 3, 5, "1-hour Python & SQL tutoring session", 499, 1, dt.datetime(2026, 7, 28))]   # gig 6 is paused
EXIST_SVCS = [(1, 4, 6, "Deep home cleaning (2BHK)", 1499, "Surat", dt.datetime(2026, 7, 30)), (2, 4, 6, "Kitchen & bathroom deep clean", 899, "Surat", dt.datetime(2026, 7, 31)),
              (3, 5, 7, "AC service & gas check", 699, "Ahmedabad", dt.datetime(2026, 8, 2)), (4, 5, 9, "Basic electrical fixes (per visit)", 399, "Ahmedabad", dt.datetime(2026, 8, 3)),
              (5, 4, 10, "Birthday party setup & decoration", 2499, "Surat", dt.datetime(2026, 8, 5))]

# ----------------------------------------------------------------- generate users
used_names, used_emails, used_phones = set(), {"admin@gigmitra.local"} | {f"{n}@example.com" for n in "riya arjun meera kabir neha aarav diya rohan sneha vikram".split()}, set()
used_phones |= {"9999999999"} | {f"98100000{i:02d}" for i in range(2, 7)} | {f"98200000{i:02d}" for i in range(7, 12)}
def new_identity():
    while True:
        n = f"{rng.choice(FIRST)} {rng.choice(LAST)}"
        if n in used_names: continue
        used_names.add(n)
        base = n.lower().replace(" ", ".")
        email, i = f"{base}@example.com", 1
        while email in used_emails: i += 1; email = f"{base}{i}@example.com"
        used_emails.add(email)
        while True:
            ph = str(rng.choice([6, 7, 8, 9])) + "".join(str(rng.randint(0, 9)) for _ in range(9))
            if ph not in used_phones: used_phones.add(ph); break
        return n, email, ph

providers = dict(EXIST_PROV)      # id -> info (existing + new)
customers = {k: dict(city=v[0], created=v[1], pop=1.0, disabled_at=None) for k, v in EXIST_CUST.items()}
for pid in providers: providers[pid].setdefault("disabled_at", None); providers[pid].setdefault("approved", True); providers[pid].setdefault("existing", True)
uid = 12
new_provider_ids = []
n_digital = 33
for i in range(N_NEW_PROVIDERS):
    n, e, ph = new_identity()
    digital = i < n_digital
    cat1 = rng.choice([1, 2, 3, 4, 5] if digital else [6, 7, 8, 9, 10])
    pool = [1, 2, 3, 4, 5] if digital else [6, 7, 8, 9, 10]
    cat2 = rng.choice([c for c in pool if c != cat1])
    city = wchoice(CITIES)
    if not digital: city = wchoice(CITIES[:8])         # local pros cluster in bigger service cities
    created = rand_dt(dt.datetime(2025, 11, 1), dt.datetime(2026, 8, 30))
    pending = False
    providers[uid] = dict(name=n, email=e, phone=ph, cat=[cat1, cat2], city=city, created=created, q=min(4.9, max(3.0, rng.gauss(4.35, 0.45))),
                          pop=rng.lognormvariate(0, 0.4), disabled_at=None, approved=True, existing=False, digital=digital)
    new_provider_ids.append(uid); uid += 1
# a few pending providers (recent signups) and a few disabled ones
pending_ids = rng.sample(new_provider_ids[-20:], 5)
for pid in pending_ids:
    providers[pid]["approved"] = False; providers[pid]["created"] = rand_dt(dt.datetime(2026, 10, 1), dt.datetime(2026, 10, 19))
disabled_prov = rng.sample([p for p in new_provider_ids if providers[p]["approved"] and p not in pending_ids and providers[p]["created"] < dt.datetime(2026, 7, 1)], 3)
for pid in disabled_prov: providers[pid]["disabled_at"] = rand_dt(dt.datetime(2026, 8, 20), dt.datetime(2026, 10, 5))
cust_ids = []
for i in range(N_NEW_CUSTOMERS):
    n, e, ph = new_identity()
    created = rand_dt(dt.datetime(2025, 11, 15), dt.datetime(2026, 10, 14))
    customers[uid] = dict(name=n, email=e, phone=ph, city=wchoice(CITIES), created=created, pop=rng.lognormvariate(0, 0.9), disabled_at=None, existing=False)
    cust_ids.append(uid); uid += 1
disabled_cust = rng.sample([c for c in cust_ids if customers[c]["created"] < dt.datetime(2026, 7, 1)], 4)
for cid in disabled_cust: customers[cid]["disabled_at"] = rand_dt(dt.datetime(2026, 8, 20), dt.datetime(2026, 10, 5))

# ----------------------------------------------------------------- profiles, experience, portfolio
profiles, experience, portfolio = [], [], []
for pid in new_provider_ids:
    p = providers[pid]
    exp_rows, earliest = [], 2026
    jobs = rng.randint(1, 3)
    year = rng.randint(2022, 2025) if jobs else 2025
    end_year = None if rng.random() < 0.6 else year
    ys = []
    cur_end = 2026 if end_year is None else end_year
    for j in range(jobs):
        length = rng.randint(1, 4)
        start = max(2014, cur_end - length)
        ys.append((start, None if (j == 0 and end_year is None) else cur_end))
        cur_end = start - rng.randint(0, 1)
    for j, (s, e) in enumerate(ys):
        cat = rng.choice(p["cat"])
        orgs = ORGS_D if p["digital"] else ORGS_L
        if j == len(ys) - 1 and False: pass
        org = rng.choice(orgs)
        role = "Freelancer" if org.startswith("Self-employed") else rng.choice(ROLE_T[cat])
        desc = f"Worked on {CAT_NAME[cat].lower()} projects for local clients and small businesses." if rng.random() < 0.75 else None
        experience.append((pid, role, org, s, e, desc)); earliest = min(earliest, s)
    years = max(1, min(15, 2026 - earliest))
    c1 = p["cat"][0]
    skills = ",".join(rng.sample(SKILLS[c1], 3) + rng.sample(SKILLS[p["cat"][1]], 2))
    langs = "English, Hindi" + (", " + LANG_BY_CITY[p["city"]] if p["city"] in LANG_BY_CITY else "")
    bio = (f"I am a {HEADLINES[c1].lower()} based in {p['city']} with {years} years of experience. "
           f"I focus on {CAT_NAME[c1].lower()} and {CAT_NAME[p['cat'][1]].lower()}, and I always confirm the details before I start. "
           f"Clear communication and on-time delivery are my priorities.")
    profiles.append((pid, HEADLINES[c1] + " in " + p["city"], bio, skills, years, langs))
    for _ in range(rng.randint(2, 4)):
        cat = rng.choice(p["cat"]); title = rng.choice(PORT_T[cat]).format(c=rng.choice(CLIENTS))
        yr = rng.randint(max(2019, 2026 - years), 2026)
        slug = re.sub(r"[^a-z0-9]+", "-", title.lower()).strip("-")[:40]
        url = f"https://portfolio.example.com/{slug}-{pid}" if rng.random() < 0.45 else None
        portfolio.append((pid, title, f"A {CAT_NAME[cat].lower()} project completed for {rng.choice(CLIENTS)}. Delivered on schedule with positive feedback.", url, yr))

# ----------------------------------------------------------------- listings
gigs = [dict(id=g[0], user=g[1], cat=g[2], title=g[3], price=g[4], days=g[5], created=g[6], status="active") for g in EXIST_GIGS]
svcs = [dict(id=s[0], user=s[1], cat=s[2], title=s[3], price=s[4], city=s[5], created=s[6], status="active") for s in EXIST_SVCS]
dig = [p for p in new_provider_ids if providers[p]["digital"] and providers[p]["approved"]]
loc = [p for p in new_provider_ids if not providers[p]["digital"] and providers[p]["approved"]]
def split_total(total, n):
    base, extra = divmod(total, n)
    arr = [base + (1 if i < extra else 0) for i in range(n)]; rng.shuffle(arr); return arr
for pid, cnt in zip(dig, split_total(TARGET_GIGS - 6 - 0, len(dig))):
    p = providers[pid]; pool = [(c, t) for c in p["cat"] for t in GIG_T[c]]
    for c, t in rng.sample(pool, min(cnt, len(pool))):
        gigs.append(dict(user=pid, cat=c, title=t[0], desc=t[1], price=clean_int(t[2]), days=t[3], created=rand_dt(p["created"] + dt.timedelta(days=1), min(NOW - dt.timedelta(days=2), p["created"] + dt.timedelta(days=120))),
                         status="paused" if rng.random() < 0.07 or p["disabled_at"] else "active"))
for pid, cnt in zip(loc, split_total(TARGET_SERVICES - 5, len(loc))):
    p = providers[pid]; pool = [(c, t) for c in p["cat"] for t in SVC_T[c]]
    for c, t in rng.sample(pool, min(cnt, len(pool))):
        svcs.append(dict(user=pid, cat=c, title=t[0], desc=t[1], price=clean_int(t[2]), mins=t[3], radius=t[4], city=p["city"], created=rand_dt(p["created"] + dt.timedelta(days=1), min(NOW - dt.timedelta(days=2), p["created"] + dt.timedelta(days=120))),
                         status="paused" if rng.random() < 0.06 or p["disabled_at"] else "active"))
next_gid = 7                    # gigs 1-6 exist
for g in gigs:
    if "id" not in g: g["id"] = next_gid; next_gid += 1
next_sid = 6
for s in svcs:
    if "id" not in s: s["id"] = next_sid; next_sid += 1
# unique-ish titles inside one provider are guaranteed by sampling without replacement

# ----------------------------------------------------------------- orders
listings = []
for g in gigs:
    if g["status"] == "active": listings.append(dict(type="gig", **g))
for s in svcs:
    if s["status"] == "active": listings.append(dict(type="service", **s))
for l in listings: l["w"] = providers[l["user"]]["pop"] * rng.lognormvariate(0, 0.5)
def cust_pool(created, city=None):
    c = [(cid, v) for cid, v in customers.items() if v["created"] < created - dt.timedelta(hours=1)]
    if city:
        same = [x for x in c if x[1]["city"] == city]
        if same and rng.random() < 0.85: c = same
    return c
orders = []
guard = 0
while len(orders) < N_ORDERS and guard < 100000:
    guard += 1
    l = rng.choices(listings, [x["w"] for x in listings])[0]
    sel = providers[l["user"]]
    lo = max(l["created"], sel["created"]) + dt.timedelta(days=1)
    if lo >= NOW - dt.timedelta(hours=6): continue
    t = (rng.random() ** 0.55)
    created = day_time(lo + (NOW - dt.timedelta(hours=6) - lo) * t)
    if created > NOW - dt.timedelta(hours=2): continue
    if sel["disabled_at"] and created > sel["disabled_at"]: continue
    pool = cust_pool(created, l.get("city"))
    if not pool: continue
    pool = [x for x in pool if not (x[1]["disabled_at"] and created > x[1]["disabled_at"])]
    if not pool: continue
    buyer = rng.choices([x[0] for x in pool], [x[1]["pop"] for x in pool])[0]
    age = (NOW - created).days
    if age <= 2:   st = wchoice([("pending", 45), ("accepted", 30), ("in_progress", 15), ("cancelled", 10)])
    elif age <= 7: st = wchoice([("pending", 8), ("accepted", 18), ("in_progress", 30), ("completed", 39), ("cancelled", 5)])
    elif age <= 21: st = wchoice([("completed", 76), ("in_progress", 8), ("accepted", 4), ("cancelled", 9), ("pending", 3)])
    else:          st = wchoice([("completed", 90), ("cancelled", 10)])
    sched = None
    if l["type"] == "service":
        sched = day_time(created + dt.timedelta(days=rng.randint(1, 8)))
        if sched > NOW and st in ("in_progress", "completed"): st = "accepted"
        done = sched + dt.timedelta(hours=rng.randint(2, 6))
    else:
        done = created + dt.timedelta(days=l["days"], hours=rng.randint(0, 40))
    if st == "completed" and done > NOW - dt.timedelta(hours=3): st = "in_progress"
    note_pool = NOTES_D if l["type"] == "gig" else NOTES_L
    orders.append(dict(buyer=buyer, seller=l["user"], type=l["type"], item=l["id"], title=l["title"], price=l["price"], sched=sched,
                       note=rng.choice(note_pool), status=st, created=created, done=done, cat=l["cat"]))
orders.sort(key=lambda o: o["created"])
for i, o in enumerate(orders): o["id"] = 12 + i

# ----------------------------------------------------------------- reviews & messages
reviews, messages = [], []
rid = 7
for o in orders:
    if o["status"] == "completed":
        age = (NOW - o["done"]).days
        prob = 0.88 if age >= 7 else (0.6 if age >= 3 else 0.25)
        if rng.random() < prob:
            x = providers[o["seller"]]["q"] + rng.gauss(0, 0.85)
            rating = int(min(5, max(1, round(x))))
            c = o["cat"]
            if rng.random() < 0.07: text = ""
            elif rating >= 4: text = " ".join(filter(None, [rng.choice(OPEN[rating]), rng.choice(POS[c]), rng.choice(CLOSE_POS)]))
            else: text = " ".join(filter(None, [rng.choice(OPEN[rating]), rng.choice(NEG[c]), rng.choice(CLOSE_NEG)]))
            when = o["done"] + dt.timedelta(hours=rng.randint(2, 72))
            if when <= NOW:
                reviews.append((rid, o["id"], o["buyer"], rating, text, when)); rid += 1
    if o["status"] != "cancelled" and rng.random() < (0.55 if o["status"] in ("accepted", "in_progress", "pending") else 0.3):
        digital = o["type"] == "gig"
        bpool, spool = (MSG_BUY_D, MSG_SEL_D) if digital else (MSG_BUY_L, MSG_SEL_L)
        t = o["created"]; n = rng.randint(2, 5)
        for k in range(n):
            t = t + dt.timedelta(minutes=rng.randint(8, 600))
            if t > NOW: break
            sender = o["buyer"] if k % 2 == 0 else o["seller"]
            messages.append((o["id"], sender, (bpool if k % 2 == 0 else spool)[min(k // 1, 4)] if rng.random() < 0.6 else rng.choice(bpool if k % 2 == 0 else spool), t))

# ----------------------------------------------------------------- reports
reports, open_pairs = [], set()
rpid = 4
def mk_report(o, reporter, reported, reason, status, created):
    global rpid
    kind = o["type"] if o else rng.choice(["gig", "service"])
    details = REPORT_TXT[reason][kind]
    note = handled = resolved = None
    if status == "resolved": note, handled, resolved = rng.choice(RES_NOTES), 1, created + dt.timedelta(hours=rng.randint(6, 96))
    if status == "dismissed": note, handled, resolved = rng.choice(DIS_NOTES), 1, created + dt.timedelta(hours=rng.randint(6, 96))
    if resolved and resolved > NOW: resolved = NOW - dt.timedelta(minutes=30)
    reports.append((rpid, reporter, reported, o["id"] if o else None, reason, details, status, note, handled, created, resolved)); rpid += 1
cands = [o for o in orders if o["status"] in ("completed", "cancelled", "in_progress") and (NOW - o["created"]).days >= 3]
rng.shuffle(cands)
plan = ["open"] * 9 + ["resolved"] * 10 + ["dismissed"] * 6
for st in plan:
    for o in cands:
        reporter, reported = (o["buyer"], o["seller"]) if rng.random() < 0.78 else (o["seller"], o["buyer"])
        if st == "open":
            if (reporter, reported) in open_pairs: continue
            lo = max(o["created"] + dt.timedelta(days=1), NOW - dt.timedelta(days=14))
            if lo >= NOW - dt.timedelta(hours=5): continue
            created = rand_dt(lo, NOW - dt.timedelta(hours=5)); open_pairs.add((reporter, reported))
        else:
            lo = o["created"] + dt.timedelta(days=1); hi = min(NOW - dt.timedelta(days=3), o["created"] + dt.timedelta(days=25))
            if lo >= hi: continue
            created = rand_dt(lo, hi)
        mk_report(o, reporter, reported, wchoice([("no_show", 30), ("poor_quality", 28), ("rude_behavior", 14), ("fraud", 8), ("other", 20)]), st, created)
        cands.remove(o); break
# disabled accounts each have a resolved report explaining why
for uid2 in disabled_prov + disabled_cust:
    v = providers.get(uid2) or customers.get(uid2)
    mine = [o for o in orders if (o["seller"] == uid2 or o["buyer"] == uid2) and o["created"] < v["disabled_at"] - dt.timedelta(days=1)]
    if mine:
        o = rng.choice(mine); reporter = o["buyer"] if o["seller"] == uid2 else o["seller"]
        created = o["created"] + dt.timedelta(days=1)
        reason = "no_show" if o["seller"] == uid2 else "rude_behavior"
        mk_report(o, reporter, uid2, reason, "resolved", min(created, v["disabled_at"] - dt.timedelta(hours=8)))
    else:
        reporter = rng.choice(cust_ids if uid2 in providers else new_provider_ids)
        mk_report(None, reporter, uid2, "other", "resolved", v["disabled_at"] - dt.timedelta(days=1))
    reports[-1] = reports[-1][:7] + ("Repeated complaints. The account has been disabled.",) + reports[-1][8:]

# ----------------------------------------------------------------- write SQL
def rows(table, cols, data):
    out = []
    for i in range(0, len(data), 100):
        out.append(f"INSERT INTO {table} ({', '.join(cols)}) VALUES\n " + ",\n ".join("(" + ",".join(q(v) for v in r) + ")" for r in data[i:i + 100]) + ";")
    return "\n".join(out)
sql = [BEGIN, "-- Auto-generated by tools/generate_seed.py (deterministic). Do not edit by hand; re-run the script instead.",
       f"-- {len(new_provider_ids)} extra providers, {len(cust_ids)} extra customers, extra listings, {len(orders)} orders, reviews, messages and reports.",
       "-- Every generated account uses the password: pass123", ""]
urows = []
for pid in new_provider_ids:
    p = providers[pid]
    urows.append((pid, p["name"], p["email"], HASH, "provider", p["phone"], p["city"], 1 if p["approved"] else 0, 0 if p["disabled_at"] else 1, p["created"]))
for cid in cust_ids:
    c = customers[cid]
    urows.append((cid, c["name"], c["email"], HASH, "customer", c["phone"], c["city"], 1, 0 if c["disabled_at"] else 1, c["created"]))
sql.append(rows("users", "id,name,email,password_hash,role,phone,city,is_approved,is_active,created_at".split(","), urows))
sql.append(rows("provider_profiles", "user_id,headline,bio,skills,years_experience,languages".split(","), profiles))
sql.append(rows("provider_experience", "user_id,role_title,organisation,start_year,end_year,description".split(","), experience))
sql.append(rows("provider_portfolio", "user_id,title,description,project_url,completed_year".split(","), portfolio))
sql.append(rows("gigs", "id,user_id,category_id,title,description,base_price,delivery_time_days,status,created_at".split(","),
                [(g["id"], g["user"], g["cat"], g["title"], g["desc"], g["price"], g["days"], g["status"], g["created"]) for g in gigs if "desc" in g]))
sql.append(rows("local_services", "id,user_id,category_id,title,description,base_price,duration_minutes,city,service_radius_km,status,created_at".split(","),
                [(s["id"], s["user"], s["cat"], s["title"], s["desc"], s["price"], s["mins"], s["city"], s["radius"], s["status"], s["created"]) for s in svcs if "desc" in s]))
sql.append(rows("orders", "id,buyer_id,seller_id,item_type,item_id,item_title,price,commission_amount,scheduled_date_time,requirements,status,created_at".split(","),
                [(o["id"], o["buyer"], o["seller"], o["type"], o["item"], o["title"], o["price"], commission(o["price"]), o["sched"], o["note"], o["status"], o["created"]) for o in orders]))
sql.append(rows("reviews", "id,order_id,reviewer_id,rating,comment,created_at".split(","), reviews))
sql.append(rows("messages", "order_id,sender_id,body,created_at".split(","), messages))
sql.append(rows("reports", "id,reporter_id,reported_user_id,order_id,reason,details,status,admin_note,handled_by,created_at,resolved_at".split(","), reports))
sql.append(END)
block = "\n".join(sql) + "\n"

path = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "schema.sql")
src = open(path, encoding="utf-8").read()
if BEGIN in src: src = src[:src.index(BEGIN)].rstrip("\n") + "\n\n" + src[src.index(END) + len(END):].lstrip("\n")
marker = "-- Payments (Razorpay)"
idx = src.index(marker); idx = src.rfind("\n-- ----", 0, idx) + 1
src = src[:idx] + block + "\n" + src[idx:]
open(path, "w", encoding="utf-8").write(src)
st = {}
for o in orders: st[o["status"]] = st.get(o["status"], 0) + 1
print("providers", len(providers), "customers", len(customers), "gigs", len(gigs), "services", len(svcs), "orders", len(orders) + 11, st,
      "reviews", len(reviews) + 6, "messages", len(messages) + 5, "reports", len(reports) + 3, "pending provs", len(pending_ids), "size KB", len(block) // 1024)
