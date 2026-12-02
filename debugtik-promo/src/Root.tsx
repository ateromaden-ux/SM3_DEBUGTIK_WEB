import { Composition } from "remotion";
import { MyComposition } from "./Composition";

export const RemotionRoot: React.FC = () => {
  return (
    <Composition
      id="DebugTIKLaunch"
      component={MyComposition}
      width={1920}
      height={1080}
      fps={30}
      durationInFrames={4500}
    />
  );
};
