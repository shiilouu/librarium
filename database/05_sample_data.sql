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
    (6, 'Smaller and Smaller Circles', 'F.H. Batacan', '9789712722949', 'Landmark Philippine crime and mystery novel set in Payatas.', 449.00, 8, 3, NULL, TRUE);
