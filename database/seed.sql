USE skillswap;
-- Every demo account uses the password:  Password@123   ({{HASH}} is replaced by install.php)
INSERT INTO users (id,name,email,password_hash,role) VALUES
(1,'Site Admin','admin@skillswap.test','{{HASH}}','admin'),
(2,'Aarav Sharma','aarav@skillswap.test','{{HASH}}','student'),
(3,'Bhavna Rao','bhavna@skillswap.test','{{HASH}}','student'),
(4,'Chitra Iyer','chitra@skillswap.test','{{HASH}}','student'),
(5,'Dev Malhotra','dev@skillswap.test','{{HASH}}','student'),
(6,'Esha Kapoor','esha@skillswap.test','{{HASH}}','student'),
(7,'Farhan Ali','farhan@skillswap.test','{{HASH}}','student'),
(8,'Ishaan Verma','ishaan@skillswap.test','{{HASH}}','student'),
(9,'Meera Nair','meera@skillswap.test','{{HASH}}','student'),
(10,'Rohan Das','rohan@skillswap.test','{{HASH}}','student'),
(11,'Sana Qureshi','sana@skillswap.test','{{HASH}}','student'),
(12,'Kabir Bose','kabir@skillswap.test','{{HASH}}','student'),
(13,'Tara Menon','tara@skillswap.test','{{HASH}}','student');

INSERT INTO profiles (user_id,bio,college,branch,learning_level,preferred_mode) VALUES
(1,'Platform administrator.','','',NULL,NULL),
(2,'Final-year student who loves object-oriented programming and wants to get into data work.','City Engineering College','Computer Science','intermediate','online'),
(3,'Python and ML hobbyist, keen to strengthen my Java for placements.','City Engineering College','Information Technology','beginner','both'),
(4,'Product design enthusiast learning to turn designs into working React apps.','Metro Institute of Technology','Computer Science','intermediate','online'),
(5,'Front-end developer who wants better design instincts and photography skills.','Metro Institute of Technology','Computer Science','intermediate','both'),
(6,'Photographer and video editor who wants to speak confidently on stage.','City Arts & Science College','Media Studies','beginner','offline'),
(7,'Debate club captain learning to code and edit video.','City Engineering College','Mechanical','beginner','both'),
(8,'Backend builder who likes clean APIs and wants to get comfortable with browser JavaScript.','City Engineering College','Information Technology','intermediate','online'),
(9,'Front-end student who enjoys accessible interfaces and wants to learn server-side PHP and SQL.','Metro Institute of Technology','Computer Science','intermediate','online'),
(10,'Electronics student practising low-level programming and looking for Python data skills.','City Engineering College','Electronics','beginner','both'),
(11,'Statistics student who works with Python and SQL and wants stronger C/C++ fundamentals.','City Arts & Science College','Statistics','intermediate','both'),
(12,'Visual communication student who designs posters and edits video, and wants to present ideas better.','City Arts & Science College','Visual Communication','intermediate','online'),
(13,'Computer science student who coaches public speaking and wants help with design and video editing.','City Engineering College','Computer Science','beginner','both');

INSERT INTO skills (id,name,category,description) VALUES
(1,'Java','Programming','Core Java and object-oriented design'),
(2,'Python','Programming','Python scripting and data basics'),
(3,'C','Programming','C programming fundamentals'),
(4,'C++','Programming','C++ and STL'),
(5,'HTML','Web Development','Semantic HTML5 pages'),
(6,'CSS','Web Development','Responsive layouts and styling'),
(7,'JavaScript','Web Development','Browser scripting and Fetch API'),
(8,'PHP','Web Development','Server-side PHP 8'),
(9,'MySQL','Databases','Relational design and SQL'),
(10,'React','Web Development','Component-based UIs'),
(11,'UI/UX','Design','Interface and experience design'),
(12,'Graphic Design','Design','Posters, logos and layout'),
(13,'Video Editing','Media','Editing and storytelling'),
(14,'Public Speaking','Communication','Presenting with confidence'),
(15,'Photography','Media','Composition and lighting');

INSERT INTO user_skills (user_id,skill_id,skill_type,proficiency_level) VALUES
(2,1,'teach','advanced'),(2,2,'learn','beginner'),(2,14,'learn','beginner'),
(3,2,'teach','intermediate'),(3,1,'learn','beginner'),
(4,11,'teach','advanced'),(4,5,'teach','intermediate'),(4,10,'learn','beginner'),(4,12,'learn','beginner'),
(5,10,'teach','intermediate'),(5,7,'teach','advanced'),(5,11,'learn','beginner'),(5,15,'learn','beginner'),
(6,15,'teach','advanced'),(6,13,'teach','intermediate'),(6,14,'learn','beginner'),(6,7,'learn','beginner'),
(7,14,'teach','advanced'),(7,1,'learn','beginner'),(7,13,'learn','beginner'),(7,15,'learn','beginner'),
(8,9,'teach','advanced'),(8,8,'teach','intermediate'),(8,7,'learn','beginner'),(8,6,'learn','beginner'),
(9,6,'teach','advanced'),(9,7,'teach','intermediate'),(9,8,'learn','beginner'),(9,9,'learn','beginner'),
(10,3,'teach','intermediate'),(10,4,'teach','intermediate'),(10,2,'learn','beginner'),(10,9,'learn','beginner'),
(11,2,'teach','advanced'),(11,9,'teach','intermediate'),(11,3,'learn','beginner'),(11,4,'learn','beginner'),
(12,12,'teach','advanced'),(12,13,'teach','intermediate'),(12,14,'learn','beginner'),(12,11,'learn','beginner'),
(13,14,'teach','advanced'),(13,11,'teach','intermediate'),(13,12,'learn','beginner'),(13,13,'learn','beginner');

INSERT INTO availability_slots (user_id,day_of_week,start_time,end_time) VALUES
(2,1,'18:00','20:00'),(2,3,'18:00','20:00'),
(3,1,'18:30','21:00'),(3,6,'10:00','12:00'),
(4,2,'17:00','19:00'),
(5,2,'17:30','19:30'),(5,4,'16:30','18:00'),(5,6,'11:00','13:00'),
(6,4,'16:00','18:00'),
(7,3,'18:00','19:00'),(7,4,'16:30','18:00'),
(8,1,'19:00','21:00'),(8,4,'18:00','20:00'),
(9,1,'19:30','21:00'),(9,6,'10:00','12:00'),
(10,2,'17:00','19:00'),(10,5,'18:00','20:00'),
(11,2,'17:30','19:00'),(11,5,'18:30','20:00'),
(12,2,'17:30','19:00'),(12,3,'17:00','19:00'),(12,6,'11:00','13:00'),
(13,3,'18:00','20:00'),(13,4,'16:30','18:00'),(13,6,'11:30','13:00');

-- Six accepted exchanges. Every student has an active partner, chat and learning room.
INSERT INTO exchange_requests (id,sender_id,receiver_id,status,message,responded_at) VALUES
(1,3,2,'accepted','Hi Aarav! I can teach you Python if you help me with Java.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(2,5,4,'accepted','Hi Chitra! I can teach you React in return for UI/UX lessons.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 DAY)),
(3,6,7,'accepted','Farhan, I can help with photography and video if you coach my public speaking.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(4,8,9,'accepted','Meera, I can show you PHP and MySQL if you help me with JavaScript.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(5,10,11,'accepted','Sana, I can teach C and C++ in exchange for Python and SQL help.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(6,12,13,'accepted','Tara, I can design your slides and edit video if you coach my presentation.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY));
INSERT INTO request_skills (request_id,offered_skill_id,requested_skill_id) VALUES
(1,2,1),(2,10,11),(3,15,14),(4,9,7),(5,3,2),(6,12,14);

INSERT INTO conversations (id,exchange_request_id) VALUES (1,1),(2,2),(3,3),(4,4),(5,5),(6,6);
INSERT INTO conversation_members (conversation_id,user_id) VALUES
(1,2),(1,3),(2,4),(2,5),(3,6),(3,7),(4,8),(4,9),(5,10),(5,11),(6,12),(6,13);
INSERT INTO messages (conversation_id,sender_id,body,created_at) VALUES
(1,3,'Thanks for accepting! Shall we start with Java classes?',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 DAY)),
(1,2,'Sure. I will share notes in the learning room. Python lists next time?',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 DAY)),
(1,3,'Perfect, see you Monday evening.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(1,2,'Great session! Booked the next one for the Python basics.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(2,5,'I have a React card component ready for our first session.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(2,4,'Great. I will bring the mobile layout and design tokens. See you Tuesday.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(3,6,'I will bring two portrait edits so we can talk about lighting.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(3,7,'Perfect. I will prepare a short speaking exercise and feedback sheet.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(4,8,'Can we start with DOM events? I learn best with small exercises.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(4,9,'Yes. I will prepare a tiny interactive page and share the source.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(5,10,'I pushed a C exercise about pointers. We can review it together.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(5,11,'Got it. I will bring a Python notebook with the same ideas in data structures.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 12 HOUR)),
(6,12,'I sketched a slide template for your talk. Tell me what to change.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(6,13,'This looks great. I will practise the opening with your template tomorrow.',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 8 HOUR));

INSERT INTO learning_rooms (id,exchange_request_id,title,description) VALUES
(1,1,'Exchange: Java <-> Python','Java for Bhavna, Python for Aarav'),
(2,2,'Exchange: UI/UX <-> React','React practice for Chitra, design critique for Dev'),
(3,3,'Exchange: Public Speaking <-> Photography','Speaking practice for Esha, photography for Farhan'),
(4,4,'Exchange: JavaScript <-> MySQL','Browser JavaScript for Ishaan, PHP/MySQL for Meera'),
(5,5,'Exchange: Python <-> C','Python and SQL for Rohan, C/C++ for Sana'),
(6,6,'Exchange: Public Speaking <-> Graphic Design','Presentation coaching for Kabir, design help for Tara');

INSERT INTO resources (id,room_id,uploader_id,original_name,stored_name,mime_type,file_size,created_at) VALUES
(1,1,2,'Java-Cheat-Sheet.pdf','demo-java-cheatsheet.pdf','application/pdf',964,DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY));

INSERT INTO learning_objectives (room_id,created_by,title,is_completed,completed_at) VALUES
(1,2,'Understand classes and objects',1,UTC_TIMESTAMP()),
(1,2,'Practice ArrayList and HashMap',0,NULL),
(1,3,'Write a first Python script with lists',0,NULL),
(2,4,'Map the mobile design to React components',0,NULL),
(2,5,'Review spacing and contrast on the card',0,NULL),
(3,6,'Review three portrait lighting setups',0,NULL),
(3,7,'Deliver a two-minute speaking exercise',0,NULL),
(4,8,'Handle a click event and update the DOM',0,NULL),
(4,9,'Create a PHP form that writes to MySQL',0,NULL),
(5,10,'Explain pointers with a working C example',0,NULL),
(5,11,'Reuse the pointer idea in a Python data walkthrough',0,NULL),
(6,12,'Design a clean five-slide talk template',0,NULL),
(6,13,'Practise the opening with clear pacing',0,NULL);

INSERT INTO sessions (id,room_id,organizer_id,teacher_id,topic,starts_at,duration_minutes,mode,meeting_url,location_text,status) VALUES
(1,1,2,2,'Java basics: classes and ArrayList',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY),60,'online','https://meet.jit.si/SkillSwap-Aarav-Bhavna-Java-Python',NULL,'completed'),
(2,1,3,3,'Python lists and dictionaries',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 2 DAY),60,'online','https://meet.jit.si/SkillSwap-Aarav-Bhavna-Python-Next',NULL,'scheduled'),
(3,2,4,5,'React components and state',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 2 DAY),60,'online','https://meet.jit.si/SkillSwap-Chitra-Dev-React-UIUX',NULL,'scheduled'),
(4,3,6,6,'Portrait lighting and editing',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 3 DAY),60,'online','https://meet.jit.si/SkillSwap-Esha-Farhan-Photography',NULL,'scheduled'),
(5,4,8,9,'JavaScript DOM and events',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 4 DAY),60,'online','https://meet.jit.si/SkillSwap-Ishaan-Meera-JavaScript-MySQL',NULL,'scheduled'),
(6,5,10,11,'Python data structures',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 DAY),60,'online','https://meet.jit.si/SkillSwap-Rohan-Sana-Python-C',NULL,'scheduled'),
(7,6,12,13,'Presenting with structure',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 6 DAY),60,'online','https://meet.jit.si/SkillSwap-Kabir-Tara-Public-Speaking',NULL,'scheduled'),
(8,2,4,5,'React props and state practice',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY),60,'online','https://meet.jit.si/SkillSwap-Chitra-Dev-React-Done',NULL,'completed');

INSERT INTO session_confirmations (session_id,user_id,completed,confirmed_at) VALUES
(1,2,1,UTC_TIMESTAMP()),(1,3,1,UTC_TIMESTAMP()),
(8,4,1,UTC_TIMESTAMP()),(8,5,1,UTC_TIMESTAMP());
INSERT INTO reviews (session_id,reviewer_id,reviewee_id,rating,comment) VALUES
(1,3,2,5,'Clear explanations and lots of examples.'),
(1,2,3,4,'Well prepared and punctual.'),
(8,4,5,5,'Patient with my React questions and very practical.'),
(8,5,4,4,'Great design feedback and a clear component structure.');
INSERT INTO credit_transactions (user_id,amount,transaction_type,reference_type,reference_id) VALUES
(2,10,'session_earned','session',1),
(5,10,'session_earned','session',8);
INSERT INTO notifications (user_id,type,title,body,related_url) VALUES
(4,'request','New exchange request','Dev Malhotra wants to learn UI/UX from you.','requests.php'),
(2,'session','Upcoming session','Python lists and dictionaries is coming up.','sessions.php'),
(8,'message','New message','Meera Nair sent you a message.','chat.php?c=4'),
(12,'message','New message','Tara Menon sent you a message.','chat.php?c=6');
