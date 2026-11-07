INSERT IGNORE INTO exercises (name, muscle_group, difficulty, equipment, description, instructions) VALUES
-- Chest
('Push-up', 'Chest', 'beginner', 'Bodyweight', 'The classic bodyweight chest builder.', 'Start in a high plank with hands under your shoulders. Lower your chest to just above the floor, keeping your body in a straight line, then push back up.'),
('Incline push-up', 'Chest', 'beginner', 'Bodyweight', 'An easier push-up using a raised surface.', 'Place your hands on a sturdy bench or table. Lower your chest toward it with a straight body, then push back up. The higher the surface, the easier it is.'),
('Diamond push-up', 'Chest', 'advanced', 'Bodyweight', 'A push-up that works the triceps and inner chest harder.', 'Place your hands close together so your thumbs and index fingers form a diamond. Lower your chest to your hands, keeping elbows close to your body, then press up.'),
('Dumbbell bench press', 'Chest', 'intermediate', 'Dumbbells', 'Presses a pair of dumbbells to build chest strength.', 'Lie on a bench with a dumbbell in each hand at chest level. Press them straight up until your arms are extended, then lower slowly.'),
('Dumbbell fly', 'Chest', 'intermediate', 'Dumbbells', 'Stretches and shapes the chest.', 'Lie on a bench with dumbbells above your chest and elbows slightly bent. Open your arms wide in an arc until you feel a stretch, then bring them back together.'),
-- Back
('Pull-up', 'Back', 'advanced', 'Pull-up bar', 'The best bodyweight exercise for a wide back.', 'Hang from a bar with palms facing away. Pull your chest toward the bar by driving your elbows down, then lower yourself slowly with control.'),
('Inverted row', 'Back', 'intermediate', 'Low bar or sturdy table', 'A bodyweight row for the upper back.', 'Lie under a low bar or sturdy table and grip it. Keep your body straight and pull your chest up to the bar, then lower slowly.'),
('Bent-over dumbbell row', 'Back', 'beginner', 'Dumbbells', 'Builds the muscles between and below the shoulder blades.', 'Hinge forward at the hips with a flat back, a dumbbell in each hand. Pull the weights toward your hips, squeeze your shoulder blades, then lower.'),
('Superman', 'Back', 'beginner', 'Bodyweight', 'Strengthens the lower back.', 'Lie face down with arms stretched forward. Lift your arms, chest and legs off the floor together, hold for two seconds, then lower.'),
('Lat pulldown', 'Back', 'beginner', 'Machine', 'A gym machine version of the pull-up.', 'Sit at the machine and grip the bar wider than your shoulders. Pull it down to your upper chest, then let it rise slowly.'),
('Deadlift', 'Back', 'advanced', 'Barbell', 'A heavy full-body lift that builds the back and legs.', 'Stand with the bar over your mid-foot. Hinge at the hips, grip the bar, keep your back flat, and stand up by driving through your legs. Lower it with control.'),
-- Shoulders
('Overhead dumbbell press', 'Shoulders', 'intermediate', 'Dumbbells', 'Builds strong, rounded shoulders.', 'Hold dumbbells at shoulder height. Press them overhead until your arms are straight, then lower them back to your shoulders.'),
('Lateral raise', 'Shoulders', 'beginner', 'Dumbbells', 'Targets the side of the shoulders.', 'Stand holding light dumbbells at your sides. Raise your arms out to the sides to shoulder height with a slight elbow bend, then lower slowly.'),
('Pike push-up', 'Shoulders', 'intermediate', 'Bodyweight', 'A bodyweight shoulder press.', 'Start in a downward-dog shape with hips high. Bend your elbows to lower your head toward the floor, then push back up.'),
-- Arms
('Dumbbell bicep curl', 'Arms', 'beginner', 'Dumbbells', 'The basic exercise for the front of the arm.', 'Stand with a dumbbell in each hand, palms forward. Curl the weights up to your shoulders without swinging, then lower slowly.'),
('Hammer curl', 'Arms', 'beginner', 'Dumbbells', 'Works the biceps and forearms.', 'Hold dumbbells with palms facing each other. Curl them up keeping that grip, then lower with control.'),
('Bench dips', 'Arms', 'beginner', 'Bench or chair', 'Targets the back of the arms (triceps).', 'Sit on the edge of a bench with hands beside your hips. Slide forward, lower your body by bending your elbows to about 90 degrees, then press back up.'),
('Overhead triceps extension', 'Arms', 'beginner', 'Dumbbells', 'Stretches and strengthens the triceps.', 'Hold one dumbbell with both hands overhead. Bend your elbows to lower it behind your head, then straighten your arms.'),
-- Legs
('Bodyweight squat', 'Legs', 'beginner', 'Bodyweight', 'The foundation of every leg workout.', 'Stand with feet shoulder-width apart. Sit your hips back and down as if into a chair, keeping your chest up, then stand back up.'),
('Lunges', 'Legs', 'beginner', 'Bodyweight', 'Works one leg at a time for strength and balance.', 'Step forward with one leg and lower until both knees are bent at about 90 degrees. Push through your front foot to return, then switch legs.'),
('Goblet squat', 'Legs', 'beginner', 'Dumbbell', 'A squat with weight held at the chest.', 'Hold one dumbbell against your chest. Squat down with your elbows between your knees, then stand back up.'),
('Bulgarian split squat', 'Legs', 'intermediate', 'Bench, optional dumbbells', 'A tough single-leg squat.', 'Place your back foot on a bench behind you. Lower your back knee toward the floor, then drive up through your front heel.'),
('Jump squat', 'Legs', 'intermediate', 'Bodyweight', 'Adds power and cardio to the squat.', 'Squat down, then jump up explosively. Land softly with bent knees and go straight into the next squat.'),
('Wall sit', 'Legs', 'beginner', 'Bodyweight', 'Builds leg endurance with no movement.', 'Lean your back against a wall and slide down until your knees are at 90 degrees. Hold the position for as long as you can.'),
('Calf raise', 'Legs', 'beginner', 'Bodyweight', 'Strengthens the calf muscles.', 'Stand on the edge of a step or flat floor. Rise up onto your toes, pause, then lower your heels slowly.'),
('Romanian deadlift', 'Legs', 'intermediate', 'Dumbbells', 'Builds the hamstrings and glutes.', 'Hold dumbbells in front of your thighs. Push your hips back with soft knees and a flat back until you feel a hamstring stretch, then stand tall.'),
-- Glutes
('Glute bridge', 'Glutes', 'beginner', 'Bodyweight', 'A simple way to activate the glutes.', 'Lie on your back with knees bent and feet flat. Push through your heels to lift your hips until your body forms a straight line, squeeze, then lower.'),
('Hip thrust', 'Glutes', 'intermediate', 'Bench, optional dumbbell', 'One of the best glute builders.', 'Rest your upper back on a bench with your feet flat. Drive your hips up until your torso is level, squeeze your glutes, then lower.'),
-- Core
('Plank', 'Core', 'beginner', 'Bodyweight', 'Builds a strong, stable core.', 'Rest on your forearms and toes with your body in a straight line. Keep your abs tight and hold for 20 to 60 seconds.'),
('Side plank', 'Core', 'intermediate', 'Bodyweight', 'Works the sides of the core.', 'Lie on your side and prop yourself up on one forearm. Lift your hips so your body is straight and hold, then switch sides.'),
('Crunch', 'Core', 'beginner', 'Bodyweight', 'The basic abdominal exercise.', 'Lie on your back with knees bent. Curl your shoulders off the floor using your abs, then lower slowly. Do not pull on your neck.'),
('Bicycle crunch', 'Core', 'beginner', 'Bodyweight', 'Works the abs and obliques.', 'Lie on your back with hands behind your head. Bring one knee toward the opposite elbow while straightening the other leg, and alternate sides in a pedalling motion.'),
('Russian twist', 'Core', 'intermediate', 'Bodyweight', 'Trains the obliques with a twisting motion.', 'Sit with knees bent and lean back slightly with feet raised. Rotate your torso from side to side, touching the floor beside each hip.'),
('Leg raise', 'Core', 'intermediate', 'Bodyweight', 'Targets the lower abs.', 'Lie flat with legs straight. Raise your legs to 90 degrees, then lower them slowly without letting your lower back arch off the floor.'),
('Mountain climbers', 'Core', 'intermediate', 'Bodyweight', 'A core and cardio move in one.', 'From a high plank, drive one knee toward your chest and quickly switch legs, as if running on the spot.'),
-- Cardio
('Jumping jacks', 'Cardio', 'beginner', 'Bodyweight', 'A simple full-body warm-up.', 'Jump your feet apart while raising your arms overhead, then jump back to standing. Repeat at a steady pace.'),
('High knees', 'Cardio', 'beginner', 'Bodyweight', 'Raises your heart rate quickly.', 'Run on the spot, driving your knees up toward hip height with each step and pumping your arms.'),
('Burpee', 'Cardio', 'advanced', 'Bodyweight', 'A demanding full-body exercise.', 'From standing, drop into a squat, kick your feet back to a plank, do a push-up, jump your feet in, then jump up with your arms overhead.'),
('Skipping rope', 'Cardio', 'beginner', 'Skipping rope', 'Great cardio that is easy to do at home.', 'Hold the handles and swing the rope over your head. Jump with small hops as it passes under your feet. Keep your elbows close to your sides.'),
('Brisk walking', 'Cardio', 'beginner', 'None', 'Low-impact cardio that almost anyone can do.', 'Walk at a pace that raises your heart rate but still lets you talk. Aim for 30 minutes, keeping your posture tall and arms swinging.'),
('Jogging', 'Cardio', 'intermediate', 'None', 'Steady-pace running for endurance.', 'Run at an easy pace where you can still hold a conversation. Land softly under your body and breathe steadily. Start with 10 to 15 minutes.');