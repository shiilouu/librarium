-- Reset sample data cleanly so IDs always start at 1
TRUNCATE TABLE low_stock_alerts, stock_transactions, order_items, orders, cart_items, books, categories
RESTART IDENTITY CASCADE;

-- Sample Categories and Books

INSERT INTO categories (category_name, description) VALUES
    ('Fiction', 'Novels, literary stories, and contemporary fiction'),
    ('Fantasy & Sci-Fi', 'Worlds of magic, adventure, space, and speculative fiction'),
    ('Non-Fiction', 'Essays, biographies, history, and real-world topics'),
    ('Self-Help & Productivity', 'Habits, mindset, focus, and personal growth'),
    ('Technology & Coding', 'Programming, databases, software design, and tech guides'),
    ('Filipino Literature', 'Philippine stories, poetry, essays, and local works');

INSERT INTO books (
    category_id,
    title,
    author,
    isbn,
    description,
    price,
    quantity,
    minimum_stock,
    cover_image,
    is_active
) VALUES
    (1, 'The Midnight Library', 'Matt Haig', '9780525559474', 'A novel about choices, regrets, and a library between life and death.', 549.00, 15, 5, NULL, TRUE),
    (1, 'Tomorrow, and Tomorrow, and Tomorrow', 'Gabrielle Zevin', '9780593321201', 'Decades of friendship, creativity, and game design.', 689.00, 12, 4, NULL, TRUE),
    (1, 'Normal People', 'Sally Rooney', '9781984822178', 'An intimate story of two young people growing up in Ireland.', 529.00, 8, 3, NULL, TRUE),
    (1, 'The Kite Runner', 'Khaled Hosseini', '9781594480003', 'A moving story of friendship, betrayal, and redemption.', 499.00, 10, 4, NULL, TRUE),

    (2, 'Dune', 'Frank Herbert', '9780441172719', 'Epic science fiction set on the desert planet Arrakis.', 699.00, 14, 5, NULL, TRUE),
    (2, 'Project Hail Mary', 'Andy Weir', '9780593135204', 'A lone astronaut wakes up with amnesia on a mission to save Earth.', 659.00, 9, 3, NULL, TRUE),
    (2, 'The Name of the Wind', 'Patrick Rothfuss', '9780756404741', 'The tale of Kvothe, a gifted musician and arcanist.', 679.00, 6, 3, NULL, TRUE),
    (2, 'Mistborn: The Final Empire', 'Brandon Sanderson', '9780765311788', 'A heist in a world ruled by an immortal lord using allomancy.', 649.00, 11, 4, NULL, TRUE),

    (3, 'Sapiens', 'Yuval Noah Harari', '9780062316097', 'A brief history of humankind from early ancestors to modern times.', 749.00, 13, 4, NULL, TRUE),
    (3, 'Educated', 'Tara Westover', '9780399590504', 'A memoir about growing up off the grid and pursuing education.', 579.00, 7, 3, NULL, TRUE),
    (3, 'Thinking, Fast and Slow', 'Daniel Kahneman', '9780374533557', 'How two systems shape the way we think and make decisions.', 729.00, 8, 3, NULL, TRUE),
    (3, 'Into Thin Air', 'Jon Krakauer', '9780385494786', 'A firsthand account of the 1996 Mount Everest expedition.', 559.00, 5, 3, NULL, TRUE),

    (4, 'Atomic Habits', 'James Clear', '9780735211292', 'Practical strategies for building good habits and breaking bad ones.', 599.00, 20, 6, NULL, TRUE),
    (4, 'Deep Work', 'Cal Newport', '9781455586691', 'Rules for focused success in a distracted world.', 569.00, 10, 4, NULL, TRUE),
    (4, 'The Psychology of Money', 'Morgan Housel', '9780857197689', 'Timeless lessons on wealth, greed, and happiness.', 549.00, 12, 4, NULL, TRUE),

    (5, 'Clean Code', 'Robert C. Martin', '9780132350884', 'A handbook of agile software craftsmanship and readable code.', 899.00, 6, 3, NULL, TRUE),
    (5, 'Designing Data-Intensive Applications', 'Martin Kleppmann', '9781449373320', 'Big ideas behind reliable, scalable, and maintainable systems.', 1150.00, 5, 2, NULL, TRUE),
    (5, 'Database Internals', 'Alex Petrov', '9781492040347', 'How distributed data systems and storage engines work under the hood.', 980.00, 4, 2, NULL, TRUE),

    (6, 'Dekada 70', 'Lualhati Bautista', '9789710854321', 'Classic Filipino novel chronicling a family during martial law.', 429.00, 10, 4, NULL, TRUE),
    (6, 'Smaller and Smaller Circles', 'F.H. Batacan', '9789712722949', 'Landmark Philippine crime and mystery novel set in Payatas.', 449.00, 8, 3, NULL, TRUE),

    -- Added by Shelo: shelf books on the home page (Project Hail Mary is already book 6)
    (2, 'The Hunger Games', 'Suzanne Collins', '9780439023528', 'A girl volunteers for a televised fight to the death to save her younger sister.', 499.00, 14, 5, NULL, TRUE),
    (1, 'Before the Coffee Gets Cold', 'Toshikazu Kawaguchi', '9781335430991', 'In a small Tokyo cafe, customers can travel back in time, but only until their coffee cools.', 599.00, 12, 4, NULL, TRUE),
    (2, 'Fourth Wing', 'Rebecca Yarros', '9781649374042', 'A quiet scribe is forced into a deadly war college for dragon riders.', 899.00, 10, 4, NULL, TRUE),
    (1, 'Better Than the Movies', 'Lynn Painter', '9781534467637', 'A hopeless romantic teams up with her annoying neighbor to win over her longtime crush.', 549.00, 9, 4, NULL, TRUE),
    (1, 'Heated Rivalry', 'Rachel Reid', '9781335534637', 'Two rival hockey stars hide a secret romance that could change both of their careers.', 649.00, 7, 3, NULL, TRUE),
    (2, 'The Song of Achilles', 'Madeline Miller', '9780062060624', 'The story of Achilles and Patroclus, retold from the myths of the Trojan War.', 599.00, 11, 4, NULL, TRUE),
    (1, 'Happy Place', 'Emily Henry', '9780593441275', 'A couple who secretly broke up pretend to still be together on a yearly trip with their friends.', 649.00, 3, 4, NULL, TRUE),
    (2, 'The Poppy War', 'R.F. Kuang', '9780062662569', 'A war orphan discovers a dangerous gift for shamanic power at an elite military academy.', 749.00, 6, 3, NULL, TRUE),
    (1, 'Daisy Jones & The Six', 'Taylor Jenkins Reid', '9781524798628', 'The rise and fall of a 1970s rock band, told by the people who were there.', 629.00, 10, 4, NULL, TRUE),
    (1, 'It''s All in Your Head', 'Sabina Nordqvist', '9781538771570', 'A woman with a chronic illness agrees to fake-date a former pro snowboarder from her support group.', 599.00, 8, 3, NULL, TRUE),
    (2, 'The Cruel Prince', 'Holly Black', '9780316310277', 'A mortal girl raised in the High Court of Faerie fights for a place among the fey.', 649.00, 12, 4, NULL, TRUE),
    (1, 'Where the Crawdads Sing', 'Delia Owens', '9780735219090', 'A girl who grew up alone in the North Carolina marshes becomes a suspect in a murder.', 679.00, 10, 4, NULL, TRUE),
    (1, 'Beautiful World, Where Are You', 'Sally Rooney', '9780374602604', 'Four young friends in Ireland write, argue and fall in and out of love.', 699.00, 6, 3, NULL, TRUE),
    (1, 'My Friends', 'Fredrik Backman', '9781982112820', 'A teenage artist goes on a journey to learn the story behind a famous painting.', 749.00, 9, 4, NULL, TRUE),
    (1, 'Remarkably Bright Creatures', 'Shelby Van Pelt', '9780063204157', 'A widow working night shifts at an aquarium befriends a very clever octopus.', 649.00, 11, 4, NULL, TRUE),
    (1, 'Check & Mate', 'Ali Hazelwood', '9780593619919', 'A former chess prodigy returns to the game and clashes with the world''s top player.', 599.00, 2, 4, NULL, TRUE),
    (1, 'Malibu Rising', 'Taylor Jenkins Reid', '9781524798659', 'Four famous siblings throw an end-of-summer party in 1983 that changes everything.', 649.00, 10, 4, NULL, TRUE);
